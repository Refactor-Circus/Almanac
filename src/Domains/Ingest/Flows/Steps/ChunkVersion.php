<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows\Steps;

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Ingest\Services\VersionChunker;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Chunk the version's settled parse and store the chunks in one
 * transaction, redacted when the collection asks (AC 23.5). A parse that
 * failed marks the version `unparseable` with Tarmac's reason; the chunks
 * already indexed for the document stay where they are.
 */
final class ChunkVersion
{
    public function __construct(private readonly VersionChunker $chunker) {}

    /**
     * @return array{status: string, chunks: int, failure: string|null}
     */
    public function execute(string $document, string $versionKey): array
    {
        $model = DocumentModel::withTrashed()->where('uuid', $document)->firstOrFail();
        $version = DocumentVersionModel::query()->where('document_id', $model->id)->where('version_key', $versionKey)->latest('id')->firstOrFail();
        $parse = $version->tarmac_parse_uuid === null ? null : ParseModel::query()->where('uuid', $version->tarmac_parse_uuid)->first();

        if ($parse === null || $parse->status !== ParseStatus::Completed) {
            $failure = $parse === null || $parse->failure === null ? 'Tarmac did not complete the parse.' : $parse->failure;

            Tables::db()->transaction(fn (): bool => $version->forceFill(['status' => VersionStatus::Unparseable, 'failure' => $failure])->save());

            return ['status' => VersionStatus::Unparseable->value, 'chunks' => 0, 'failure' => $failure];
        }

        $chunks = $this->chunker->fromParse($model, $version, $parse);

        return ['status' => VersionStatus::Chunked->value, 'chunks' => $chunks, 'failure' => null];
    }
}
