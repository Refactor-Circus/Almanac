<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Impex\Domains\Batch\Contracts\BatchSource;
use RefactorCircus\Impex\Domains\Batch\Data\BatchChunk;
use RefactorCircus\Impex\Domains\Batch\Data\BatchChunkItem;

/**
 * The documents an ingest run reconciles (AC 21), keyset-paged on `id`:
 * with `initial` or no window, every document; with named slugs, those;
 * otherwise every document (trashed included) changed in the window, those
 * whose `expires_at` fell between the window start minus a day and the end
 * of yesterday (an expiry touches no column), and those whose current
 * version is `pending` or `failed`.
 */
final readonly class IngestCandidates implements BatchSource
{
    /**
     * @param  list<string>|null  $documents  Slugs.
     */
    public function __construct(
        private ?string $since = null,
        private ?array $documents = null,
        private bool $initial = false,
        private bool $reparse = false,
        private bool $rechunk = false,
    ) {}

    public function chunk(?string $cursor, int $size): BatchChunk
    {
        $documents = $this->query()
            ->when($cursor !== null, fn (Builder $query) => $query->where('id', '>', (int) $cursor))
            ->orderBy('id')
            ->limit($size)
            ->get(['id', 'uuid']);

        if ($documents->isEmpty()) {
            return BatchChunk::last();
        }

        $items = $documents->map(fn (DocumentModel $document): BatchChunkItem => new BatchChunkItem($document->uuid, [
            'document' => $document->uuid,
            'reparse' => $this->reparse,
            'rechunk' => $this->rechunk,
        ]))->values()->all();

        /** @var DocumentModel $last */
        $last = $documents->last();

        return $documents->count() < $size ? BatchChunk::last($items) : BatchChunk::of($items, (string) $last->id);
    }

    /**
     * How many documents the run reconciles.
     */
    public function count(): int
    {
        return $this->query()->count();
    }

    /**
     * @return Builder<DocumentModel>
     */
    private function query(): Builder
    {
        $query = DocumentModel::withTrashed();

        if ($this->documents !== null && $this->documents !== []) {
            return $query->whereIn('slug', $this->documents);
        }

        if ($this->initial || $this->since === null || $this->since === '') {
            return $query;
        }

        $since = Carbon::parse($this->since);
        $versions = (new DocumentVersionModel)->getTable();
        $documents = (new DocumentModel)->getTable();

        return $query->where(fn (Builder $query) => $query
            ->changedSince($since)
            ->orWhere(fn (Builder $query) => $query->expiredBetween($since->copy()->subDay(), Carbon::now()->subDay()->endOfDay()))
            ->orWhereExists(fn (QueryBuilder $exists) => $exists
                ->selectRaw('1')
                ->from($versions)
                ->whereColumn("{$versions}.document_id", "{$documents}.id")
                ->whereColumn("{$versions}.version_key", "{$documents}.version_key")
                ->whereIn("{$versions}.status", [VersionStatus::Pending->value, VersionStatus::Failed->value])));
    }
}
