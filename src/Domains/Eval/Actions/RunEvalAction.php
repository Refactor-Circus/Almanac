<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Actions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Eval\Data\RunEvalData;
use RefactorCircus\Almanac\Domains\Eval\Enums\EvalLevel;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRanActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunningActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunningFailedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Services\RunScorer;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Search\Actions\RetrievePassagesAction;
use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Data\RetrievePassagesData;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Support\AccessFilter;
use RefactorCircus\Almanac\Domains\Search\Support\DocumentResult;
use RefactorCircus\Almanac\Domains\Search\Support\Passage;
use RefactorCircus\Almanac\Domains\Search\Support\SearchSettings;
use RefactorCircus\Almanac\Support\Authorization\AlmanacAbilities;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Auth\Authorizer;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use Throwable;

/**
 * Replay an eval set through the search actions and store the scored run
 * (AC 71): document-level sets through SearchDocumentsAction (paged to the
 * rank window), chunk-level sets through RetrievePassagesAction. It runs as
 * a guest with access scoping on, so a restricted document is never judged
 * as leaked; `unscoped` needs `run_evals` and `view_internal`.
 */
final class RunEvalAction extends Action
{
    public function __construct(
        private readonly SearchDocumentsAction $search,
        private readonly RetrievePassagesAction $retrieve,
        private readonly RunScorer $scorer,
        private readonly PackageRegistry $packages,
    ) {}

    protected function handle(EvalSetModel $set, RunEvalData $data, ?Authenticatable $actor = null): EvalRunModel
    {
        if ($data->unscoped && ! $this->mayRunUnscoped($actor)) {
            throw new AuthorizationException('Running an eval unscoped needs almanac.evals.run and almanac.documents.view-internal.');
        }

        $target = $data->index ?? ChunkWriter::alias();
        $access = $data->unscoped ? AccessFilter::everything() : AccessFilter::publicOnly();

        EvalRunningActionEvent::dispatch($set, $target);

        try {
            $results = [];

            foreach ($set->queries()->with('judgments')->get() as $query) {
                if ($data->only !== [] && ! in_array($query->key, $data->only, true)) {
                    continue;
                }

                $started = hrtime(true);
                $ranking = $set->level === EvalLevel::Chunk
                    ? $this->chunks($set, $query, $data, $target, $access)
                    : $this->documents($set, $query, $data, $target, $access);
                $results[$query->key] = ['ranking' => $ranking, 'ms' => round((hrtime(true) - $started) / 1e6, 1)];
            }

            $scored = $this->scorer->score($set, $results);
            $generation = IndexGenerationModel::query()->where('name', $target)->first()
                ?? ($target === ChunkWriter::alias() ? IndexGenerationModel::live($target) : null);

            $run = Tables::db()->transaction(fn (): EvalRunModel => EvalRunModel::query()->create([
                'eval_set_id' => $set->id,
                'target' => $target,
                'generation_id' => $generation?->id,
                'settings' => ['mode' => $data->mode?->value, 'rerank' => $data->rerank, 'only' => $data->only, 'unscoped' => $data->unscoped, 'level' => $set->level->value],
                'metrics' => $scored['metrics'],
                'queries' => $scored['queries'],
                'ran_by_type' => $actor instanceof Model ? $actor->getMorphClass() : null,
                'ran_by_id' => $actor?->getAuthIdentifier(),
            ]));
        } catch (Throwable $exception) {
            EvalRunningFailedActionEvent::dispatch($exception, $set, $target);

            throw $exception;
        }

        EvalRanActionEvent::dispatch($run);

        return $run;
    }

    /**
     * Document slugs, best first, paged up to the rank window.
     *
     * @return list<string>
     */
    private function documents(EvalSetModel $set, EvalQueryModel $query, RunEvalData $data, string $target, AccessFilter $access): array
    {
        $size = SearchSettings::maxSize();
        $pages = max(1, intdiv(SearchSettings::rankWindow(), $size));
        $ranking = [];

        for ($page = 1; $page <= $pages; $page++) {
            $result = $this->search->execute(new SearchDocumentsData(
                collection: $set->collection,
                query: $query->query,
                filters: $query->filters,
                boosts: $query->boosts,
                page: $page,
                size: $size,
                mode: $data->mode,
                rerank: $data->rerank,
            ), null, $target, $access);

            foreach ($result->results as $document) {
                /** @var DocumentResult $document */
                $ranking[] = $document->document;
            }

            if (count($result->results) < $size) {
                break;
            }
        }

        return array_values(array_unique($ranking));
    }

    /**
     * Chunk keys, best first.
     *
     * @return list<string>
     */
    private function chunks(EvalSetModel $set, EvalQueryModel $query, RunEvalData $data, string $target, AccessFilter $access): array
    {
        $max = config('almanac.retrieve.max_k');
        $budget = config('almanac.retrieve.max_token_budget');

        $result = $this->retrieve->execute(new RetrievePassagesData(
            collection: $set->collection,
            query: $query->query,
            filters: $query->filters,
            boosts: $query->boosts,
            mode: $data->mode,
            rerank: $data->rerank,
            topK: is_numeric($max) ? (int) $max : 30,
            tokenBudget: is_numeric($budget) ? (int) $budget : 12000,
        ), null, $target, $access);

        return array_values(array_map(fn (Passage $passage): string => $passage->chunk, $result->passages));
    }

    private function mayRunUnscoped(?Authenticatable $actor): bool
    {
        $authorizer = Authorizer::for($this->packages->get('almanac'));

        return $actor !== null
            && $authorizer->allows($actor, AlmanacAbilities::name('run_evals'))
            && $authorizer->allows($actor, AlmanacAbilities::name('view_internal'));
    }
}
