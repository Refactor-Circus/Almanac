<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Actions;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use JsonException;
use RefactorCircus\Almanac\Domains\Eval\Data\ImportEvalSetData;
use RefactorCircus\Almanac\Domains\Eval\Enums\JudgmentSource;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalSetImportedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalSetImportingActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalSetImportingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Support\TrecFormat;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Import an eval set (AC 69). Re-importing replaces the set's queries and
 * imported judgments, and keeps human judgments of queries that remain.
 */
final class ImportEvalSetAction extends Action
{
    public function __construct(private readonly Library $library) {}

    protected function handle(ImportEvalSetData $data): EvalSetModel
    {
        $queries = $this->parse($data);

        EvalSetImportingActionEvent::dispatch($data);

        try {
            [$set, $judgments] = Tables::db()->transaction(fn (): array => $this->store($data, $queries));
        } catch (Throwable $exception) {
            EvalSetImportingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        EvalSetImportedActionEvent::dispatch($set, count($queries), $judgments);

        return $set;
    }

    /**
     * @param  array<string, array{query: string, kind: ?string, filters: array<string, list<string>>, boosts: array<string, list<string>>, judgments: array<string, int>}>  $queries
     * @return array{0: EvalSetModel, 1: int}
     */
    private function store(ImportEvalSetData $data, array $queries): array
    {
        $set = EvalSetModel::query()->firstOrNew(['slug' => $data->set]);
        $set->fill([
            'collection' => $data->collection ?? $set->collection ?? $this->library->collection(null, 'collection')->key,
            'level' => $data->level,
            'primary_metric' => $data->primaryMetric,
            'description' => $data->description ?? $set->description,
        ])->save();

        EvalQueryModel::query()->where('eval_set_id', $set->id)->whereNotIn('key', array_keys($queries))->get()->each->delete();
        $count = 0;

        foreach ($queries as $key => $row) {
            $query = EvalQueryModel::query()->updateOrCreate(
                ['eval_set_id' => $set->id, 'key' => (string) $key],
                ['query' => $row['query'], 'kind' => $row['kind'], 'filters' => $row['filters'], 'boosts' => $row['boosts']],
            );

            EvalJudgmentModel::query()->where('eval_query_id', $query->id)->where('source', '!=', JudgmentSource::Human->value)->get()->each->delete();
            $human = EvalJudgmentModel::query()->where('eval_query_id', $query->id)->pluck('target')->all();

            foreach ($row['judgments'] as $target => $grade) {
                if (! in_array((string) $target, $human, true)) {
                    EvalJudgmentModel::query()->create(['eval_query_id' => $query->id, 'target' => (string) $target, 'grade' => $grade, 'source' => JudgmentSource::Imported]);
                    $count++;
                }
            }
        }

        return [$set->refresh(), $count];
    }

    /**
     * @return array<string, array{query: string, kind: ?string, filters: array<string, list<string>>, boosts: array<string, list<string>>, judgments: array<string, int>}>
     */
    private function parse(ImportEvalSetData $data): array
    {
        try {
            return $data->format === 'trec' ? $this->trec($data) : $this->jsonl($data->contents);
        } catch (InvalidArgumentException|JsonException $exception) {
            throw ValidationException::withMessages(['contents' => $exception->getMessage()]);
        }
    }

    /**
     * @return array<string, array{query: string, kind: ?string, filters: array<string, list<string>>, boosts: array<string, list<string>>, judgments: array<string, int>}>
     */
    private function trec(ImportEvalSetData $data): array
    {
        $qrels = TrecFormat::qrels((string) $data->qrels);
        $queries = [];

        foreach (TrecFormat::topics($data->contents) as $key => $query) {
            $queries[$key] = ['query' => $query, 'kind' => null, 'filters' => [], 'boosts' => [], 'judgments' => $qrels[$key] ?? []];
        }

        return $queries;
    }

    /**
     * @return array<string, array{query: string, kind: ?string, filters: array<string, list<string>>, boosts: array<string, list<string>>, judgments: array<string, int>}>
     */
    private function jsonl(string $contents): array
    {
        $queries = [];

        foreach (preg_split('/\R/', $contents) ?: [] as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            $row = json_decode($line, true, 16, JSON_THROW_ON_ERROR);
            $line = $index + 1;

            if (! is_array($row) || ! is_scalar($row['id'] ?? null) || ! is_string($row['query'] ?? null) || trim($row['query']) === '') {
                throw new InvalidArgumentException("Line {$line} needs an `id` and a `query`.");
            }

            $judgments = [];

            foreach (is_array($row['judgments'] ?? null) ? $row['judgments'] : [] as $target => $grade) {
                if (! is_numeric($grade)) {
                    throw new InvalidArgumentException("Line {$line}: the grade of [{$target}] is not a number.");
                }

                $judgments[(string) $target] = max(0, min(3, (int) $grade));
            }

            $queries[(string) $row['id']] = [
                'query' => $row['query'],
                'kind' => is_string($row['kind'] ?? null) ? $row['kind'] : null,
                'filters' => $this->lists($row['filters'] ?? []),
                'boosts' => $this->lists($row['boosts'] ?? []),
                'judgments' => $judgments,
            ];
        }

        return $queries;
    }

    /**
     * @return array<string, list<string>>
     */
    private function lists(mixed $value): array
    {
        $lists = [];

        foreach (is_array($value) ? $value : [] as $key => $values) {
            $lists[(string) $key] = array_values(array_map(strval(...), array_filter(is_array($values) ? $values : [$values], is_scalar(...))));
        }

        return $lists;
    }
}
