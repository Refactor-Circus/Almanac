<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Actions;

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Ingest\Data\ImportDocumentPagesData;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentPagesImportedActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentPagesImportingActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentPagesImportingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Services\VersionChunker;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Chunk pages parsed somewhere else into a content version (AC 18), with
 * the Markdown chunker and without calling Tarmac, and mark it `chunked`.
 * The version becomes the document's current one (an older pending
 * version is superseded); the next ingest writes its chunks.
 */
final class ImportDocumentPagesAction extends Action
{
    public function __construct(private readonly VersionChunker $chunker) {}

    protected function handle(DocumentModel $document, ImportDocumentPagesData $data): DocumentVersionModel
    {
        DocumentPagesImportingActionEvent::dispatch($document, $data);

        try {
            $version = Tables::db()->transaction(function () use ($document, $data): DocumentVersionModel {
                $version = DocumentVersionModel::query()
                    ->where('document_id', $document->id)
                    ->where('version_key', $data->versionKey)
                    ->latest('id')
                    ->first();

                if ($version === null) {
                    DocumentVersionModel::query()
                        ->where('document_id', $document->id)
                        ->where('status', VersionStatus::Pending->value)
                        ->update(['status' => VersionStatus::Superseded->value]);

                    $version = DocumentVersionModel::query()->create([
                        'document_id' => $document->id,
                        'version_key' => $data->versionKey,
                        'parser' => $data->parser,
                        'status' => VersionStatus::Pending,
                    ]);
                }

                if ($document->version_key !== $data->versionKey) {
                    $document->forceFill(['version_key' => $data->versionKey])->save();
                }

                $this->chunker->fromPages($document, $version, $data->pages, $data->parser);

                return $version->refresh();
            });
        } catch (Throwable $exception) {
            DocumentPagesImportingFailedActionEvent::dispatch($exception, $document, $data);

            throw $exception;
        }

        DocumentPagesImportedActionEvent::dispatch($document, $version);

        return $version;
    }
}
