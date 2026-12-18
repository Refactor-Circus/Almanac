<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows\Steps;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Support\Tables;

/**
 * The retention pass of `almanac:prune` (AC 34, D-025): documents trashed
 * longer than `retention.trashed_days` are deleted with their versions,
 * chunks, owners and terms (their index entries were removed when they
 * were trashed; any left are removed again), and versions `superseded`
 * longer than `retention.superseded_days` are deleted with their chunks.
 */
final class PruneRecords
{
    /**
     * Documents pruned per transaction.
     */
    private const int BATCH = 100;

    public function __construct(
        private readonly ChunkWriter $writer,
        private readonly Repository $config,
    ) {}

    /**
     * @return array{documents: int, versions: int}
     */
    public function execute(): array
    {
        $documents = 0;
        $trashedBefore = Carbon::now()->subDays($this->days('trashed_days'));

        DocumentModel::onlyTrashed()->where('deleted_at', '<', $trashedBefore)->orderBy('id')->chunkById(self::BATCH, function (EloquentCollection $batch) use (&$documents): void {
            foreach ($batch as $document) {
                $this->writer->removeDocument($document);
            }

            Tables::db()->transaction(function () use ($batch, &$documents): void {
                foreach ($batch as $document) {
                    $document->forceDelete();
                    $documents++;
                }
            });
        });

        $versions = Tables::db()->transaction(fn (): int => (int) DocumentVersionModel::query()
            ->where('status', VersionStatus::Superseded->value)
            ->where('updated_at', '<', Carbon::now()->subDays($this->days('superseded_days')))
            ->delete());

        return ['documents' => $documents, 'versions' => $versions];
    }

    private function days(string $key): int
    {
        $days = $this->config->get('almanac.retention.'.$key);

        return is_numeric($days) && (int) $days >= 0 ? (int) $days : 30;
    }
}
