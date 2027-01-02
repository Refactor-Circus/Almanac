<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Enums\GenerationStatus;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationCreatedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationCreatingActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationCreatingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Index\Support\Pipeline;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Create a concrete index `{alias}-{YmdHi}` from the configured pipeline and
 * record it as a `building` generation (AC 36). With `point` and no live
 * generation, the alias points at it at once (first install). Never deletes
 * an index.
 */
final class CreateGenerationAction extends Action
{
    public function __construct(
        private readonly SearchClient $client,
        private readonly PointAliasAction $point,
    ) {}

    protected function handle(?string $note = null, bool $point = false, ?Authenticatable $actor = null): IndexGenerationModel
    {
        GenerationCreatingActionEvent::dispatch($note, $point);

        try {
            $alias = ChunkWriter::alias();
            $pipeline = Pipeline::fromConfig();
            $name = $this->freeName($alias);

            $body = $pipeline->index;
            $body['mappings']['_meta'] = ['almanac' => ['pipeline_hash' => $pipeline->hash()]];

            $this->client->createIndex($name, $body);

            $generation = Tables::db()->transaction(fn (): IndexGenerationModel => IndexGenerationModel::query()->create([
                'name' => $name,
                'alias' => $alias,
                'connection' => (string) (config('almanac.index.write_connection') ?: config('almanac.index.connection') ?: 'default'),
                'pipeline' => $pipeline->describe(),
                'pipeline_hash' => $pipeline->hash(),
                'status' => GenerationStatus::Building,
                'created_by_type' => $actor instanceof Model ? $actor->getMorphClass() : null,
                'created_by_id' => $actor?->getAuthIdentifier(),
                'notes' => $note,
            ]));
        } catch (Throwable $exception) {
            GenerationCreatingFailedActionEvent::dispatch($exception, $note, $point);

            throw $exception;
        }

        GenerationCreatedActionEvent::dispatch($generation);

        if ($point && IndexGenerationModel::live($alias) === null) {
            $generation = $this->point->execute($generation, false, null, $actor);
        }

        return $generation;
    }

    /**
     * `{alias}-{YmdHi}`, with a suffix when two are made in one minute.
     */
    private function freeName(string $alias): string
    {
        $base = $alias.'-'.Carbon::now()->format('YmdHi');
        $name = $base;
        $suffix = 1;

        while (IndexGenerationModel::query()->where('name', $name)->exists() || $this->client->indexExists($name)) {
            $name = $base.'-'.++$suffix;
        }

        return $name;
    }
}
