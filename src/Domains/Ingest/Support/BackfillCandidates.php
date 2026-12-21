<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use Illuminate\Database\Eloquent\Builder;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Impex\Domains\Batch\Contracts\BatchSource;
use RefactorCircus\Impex\Domains\Batch\Data\BatchChunk;
use RefactorCircus\Impex\Domains\Batch\Data\BatchChunkItem;

/**
 * The published documents a backfill writes into one building generation
 * (AC 41), keyset-paged on `id`.
 */
final readonly class BackfillCandidates implements BatchSource
{
    public function __construct(
        private string $generation,
        private bool $rechunk = false,
    ) {}

    public function chunk(?string $cursor, int $size): BatchChunk
    {
        $documents = DocumentModel::query()->published()
            ->when($cursor !== null, fn (Builder $query) => $query->where('id', '>', (int) $cursor))
            ->orderBy('id')
            ->limit($size)
            ->get(['id', 'uuid']);

        if ($documents->isEmpty()) {
            return BatchChunk::last();
        }

        $items = $documents->map(fn (DocumentModel $document): BatchChunkItem => new BatchChunkItem($document->uuid, [
            'document' => $document->uuid,
            'generation' => $this->generation,
            'rechunk' => $this->rechunk,
        ]))->values()->all();

        /** @var DocumentModel $last */
        $last = $documents->last();

        return $documents->count() < $size ? BatchChunk::last($items) : BatchChunk::of($items, (string) $last->id);
    }

    public static function count(): int
    {
        return DocumentModel::query()->published()->count();
    }
}
