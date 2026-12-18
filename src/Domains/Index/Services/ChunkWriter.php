<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Services;

use Closure;
use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Exceptions\IndexWriteException;
use RefactorCircus\Almanac\Domains\Index\Exceptions\PipelineChangedException;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Support\IndexDocuments;
use RefactorCircus\Almanac\Domains\Index\Support\Pipeline;
use RefactorCircus\Almanac\Domains\Index\Support\WriteResult;

/**
 * Writes a document's stored chunks to every write target, the live
 * generation and every building one (D-006, AC 39). Writes are incremental
 * (AC 27): the `_id` is the chunk key, which carries the content hash, so
 * only missing keys are indexed (and embedded), stale keys are deleted and
 * the rest get a partial metadata update that never touches `passage`.
 */
final class ChunkWriter
{
    public function __construct(
        private readonly SearchClient $client,
        private readonly IndexDocuments $documents,
    ) {}

    /**
     * The live and building generations behind the alias.
     *
     * @return Collection<int, IndexGenerationModel>
     */
    public function targets(?string $alias = null): Collection
    {
        return IndexGenerationModel::query()->forAlias($alias ?? self::alias())->writeTargets()->orderBy('id')->get();
    }

    /**
     * The targets, refusing when there are none or one was built with
     * another pipeline (AC 44).
     *
     * @return Collection<int, IndexGenerationModel>
     */
    public function checkedTargets(): Collection
    {
        $targets = $this->targets();

        if ($targets->isEmpty()) {
            throw IndexWriteException::noTarget(self::alias());
        }

        $hash = Pipeline::fromConfig()->hash();

        foreach ($targets as $target) {
            if ($target->pipeline_hash !== $hash) {
                throw PipelineChangedException::forGeneration($target->name);
            }
        }

        return $targets;
    }

    /**
     * Write a version's chunks from ordinal `$from`, `bulk_size` at a time.
     * When `$shouldYield` says so between bulks, stop and return the next
     * ordinal; stale keys are deleted only once every chunk is written.
     *
     * @param  Collection<int, IndexGenerationModel>|null  $targets  One generation (a backfill) or every write target.
     * @param  (Closure(): bool)|null  $shouldYield
     */
    public function write(DocumentModel $document, DocumentVersionModel $version, int $from = 0, ?Closure $shouldYield = null, ?Collection $targets = null): WriteResult
    {
        $targets ??= $this->checkedTargets();
        $document->loadMissing(['owners', 'terms']);
        $chunks = $version->chunks()->get();
        $keys = $chunks->pluck('key')->all();
        $metadata = $this->documents->metadata($document);
        $existing = [];

        foreach ($targets as $target) {
            $existing[$target->name] = array_flip($this->client->ids($target->name, 'document', $document->uuid));
        }

        $pending = $chunks->filter(fn (DocumentChunkModel $chunk): bool => $chunk->ordinal >= $from);
        $lastOrdinal = (int) $chunks->max('ordinal');
        $written = 0;
        $unchanged = 0;

        foreach ($pending->chunk(self::bulkSize()) as $batch) {
            $operations = [];

            foreach ($targets as $target) {
                foreach ($batch as $chunk) {
                    if (isset($existing[$target->name][$chunk->key])) {
                        $operations[] = ['update' => ['_index' => $target->name, '_id' => $chunk->key]];
                        $operations[] = ['doc' => $metadata];
                        $unchanged++;
                    } else {
                        $operations[] = ['index' => ['_index' => $target->name, '_id' => $chunk->key]];
                        $operations[] = $this->documents->for($document, $chunk, $version->version_key);
                        $written++;
                    }
                }
            }

            $this->bulk($operations);
            $last = $batch->last();

            if ($shouldYield !== null && $last instanceof DocumentChunkModel && $last->ordinal < $lastOrdinal && $shouldYield()) {
                return new WriteResult($written, $unchanged, 0, $last->ordinal + 1);
            }
        }

        $removed = 0;

        foreach ($targets as $target) {
            $stale = array_values(array_diff(array_map(strval(...), array_keys($existing[$target->name])), $keys));
            $this->delete($target->name, $stale);
            $removed += count($stale);
        }

        return new WriteResult($written, $unchanged, $removed);
    }

    /**
     * Remove every chunk of a document from every write target (or from
     * every generation when erasing, AC 34). Returns the count removed.
     *
     * @param  Collection<int, IndexGenerationModel>|null  $targets
     */
    public function removeDocument(DocumentModel $document, ?Collection $targets = null): int
    {
        $removed = 0;

        foreach ($targets ?? $this->targets() as $target) {
            $removed += $this->client->deleteWhere($target->name, 'document', $document->uuid);
        }

        return $removed;
    }

    public static function alias(): string
    {
        $alias = config('almanac.index.alias');

        return is_string($alias) && $alias !== '' ? $alias : 'almanac';
    }

    public static function bulkSize(): int
    {
        $size = config('almanac.ingest.bulk_size');

        return is_numeric($size) && (int) $size > 0 ? (int) $size : 10;
    }

    /**
     * @param  list<string>  $ids
     */
    private function delete(string $index, array $ids): void
    {
        foreach (array_chunk($ids, 500) as $batch) {
            $this->bulk(array_map(fn (string $id): array => ['delete' => ['_index' => $index, '_id' => $id]], $batch));
        }
    }

    /**
     * @param  list<array<string, mixed>>  $operations
     */
    private function bulk(array $operations): void
    {
        if ($operations === []) {
            return;
        }

        $response = $this->client->bulk($operations);

        if (($response['errors'] ?? false) !== true) {
            return;
        }

        foreach ((array) ($response['items'] ?? []) as $item) {
            $result = is_array($item) ? (array) reset($item) : [];
            $error = $result['error'] ?? null;
            $status = $result['status'] ?? 200;

            // A delete of a key that is already gone is what we wanted.
            if (is_array($error) && ! (array_key_first((array) $item) === 'delete' && $status === 404)) {
                throw IndexWriteException::forItem((string) ($result['_index'] ?? ''), (string) ($result['_id'] ?? ''), $error);
            }
        }
    }
}
