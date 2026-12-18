<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows\Steps;

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Ingest\Services\VersionChunker;
use RefactorCircus\Almanac\Domains\Library\Contracts\PublicationRule;
use RefactorCircus\Almanac\Support\Tables;

/**
 * The first step of `almanac:index-document` (AC 23.1): stand down when the
 * version is stale (`superseded`) or the document is no longer published
 * (`removed`, its chunks leave the write targets); otherwise record the run
 * on the version and say what is left to do: `write` stored chunks, `chunk`
 * the stored parse, or `parse` from the start.
 */
final class PrepareIndexRun
{
    public function __construct(
        private readonly PublicationRule $publication,
        private readonly ChunkWriter $writer,
        private readonly VersionChunker $chunker,
    ) {}

    /**
     * @return array{state: string}
     */
    public function execute(string $document, string $versionKey, string $run, bool $reparse = false): array
    {
        $model = DocumentModel::withTrashed()->with(['owners', 'terms'])->where('uuid', $document)->first();

        if ($model === null || ! $this->publication->publishes($model)) {
            $this->writer->removeDocument($model ?? (new DocumentModel)->forceFill(['uuid' => $document]));

            return ['state' => 'removed'];
        }

        $version = $model->currentVersion();

        if ($version === null || $version->version_key !== $versionKey || $version->status === VersionStatus::Superseded) {
            return ['state' => 'superseded'];
        }

        Tables::db()->transaction(fn (): bool => $version->forceFill(['index_run_id' => $run])->save());

        if (! $reparse && $version->status->hasChunks() && ($this->chunker->isCurrent($model, $version) || $version->tarmac_parse_uuid === null)) {
            return ['state' => 'write'];
        }

        if (! $reparse && $this->chunker->parseOf($version) !== null) {
            return ['state' => 'chunk'];
        }

        return ['state' => 'parse'];
    }
}
