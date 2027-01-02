<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Actions;

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Ingest\Data\PurgeDocumentData;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentPurgedActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentPurgingActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentPurgingFailedActionEvent;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Tarmac\Facades\Tarmac;
use Throwable;

/**
 * Erase a document at once (AC 34, `almanac.documents.purge`): its entries
 * in every generation (live, building and retired, wherever the index
 * still exists), its chunks, versions, owners and terms, the row itself,
 * and, with `purge_tarmac`, its Tarmac documents and their parses. The
 * events carry ids only, so the audit record holds no content.
 */
final class PurgeDocumentAction extends Action
{
    public function __construct(
        private readonly ChunkWriter $writer,
        private readonly SearchClient $client,
    ) {}

    protected function handle(DocumentModel $document, PurgeDocumentData $data): void
    {
        DocumentPurgingActionEvent::dispatch($document->uuid, $document->collection, $document->slug, $data->purgeTarmac);

        try {
            $generations = IndexGenerationModel::query()->orderBy('id')->get()
                ->filter(fn (IndexGenerationModel $generation): bool => $this->client->indexExists($generation->name))
                ->values();
            $removed = $this->writer->removeDocument($document, $generations);
            $tarmac = $this->tarmacDocuments($document);

            Tables::db()->transaction(function () use ($document): void {
                $document->forceDelete();
            });

            if ($data->purgeTarmac) {
                foreach ($tarmac as $uuid) {
                    Tarmac::delete($uuid);
                }
            }
        } catch (Throwable $exception) {
            DocumentPurgingFailedActionEvent::dispatch($exception, $document->uuid, $document->collection, $document->slug, $data->purgeTarmac);

            throw $exception;
        }

        DocumentPurgedActionEvent::dispatch($document->uuid, $document->collection, $document->slug, $removed);
    }

    /**
     * The Tarmac documents the document and its versions point at.
     *
     * @return list<string>
     */
    private function tarmacDocuments(DocumentModel $document): array
    {
        $uuids = DocumentVersionModel::query()
            ->where('document_id', $document->id)
            ->whereNotNull('tarmac_document_uuid')
            ->pluck('tarmac_document_uuid')
            ->push($document->tarmac_document_uuid)
            ->filter(fn (mixed $uuid): bool => is_string($uuid) && $uuid !== '')
            ->unique()
            ->values()
            ->all();

        /** @var list<string> $uuids */
        return $uuids;
    }
}
