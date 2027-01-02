<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Actions;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use RefactorCircus\Almanac\Domains\Document\Data\ListDocumentChunksData;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentChunksListedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentChunksListingActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentChunksListingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * The stored chunks of a document's version (the current one unless named),
 * in reading order, a page at a time. A document with no such version has
 * none.
 */
final class ListDocumentChunksAction extends Action
{
    /**
     * @return LengthAwarePaginator<int, DocumentChunkModel>
     */
    protected function handle(DocumentModel $document, ListDocumentChunksData $data = new ListDocumentChunksData): LengthAwarePaginator
    {
        DocumentChunksListingActionEvent::dispatch($document, $data);

        try {
            $versionKey = $data->version ?? $document->version_key;
            $version = DocumentVersionModel::query()->where('document_id', $document->id)->where('version_key', (string) $versionKey)->latest('id')->first();

            $chunks = DocumentChunkModel::query()
                ->where('document_version_id', $version->id ?? 0)
                ->orderBy('ordinal')
                ->paginate($data->perPage, ['*'], 'page', $data->page);
        } catch (Throwable $exception) {
            DocumentChunksListingFailedActionEvent::dispatch($exception, $document, $data);

            throw $exception;
        }

        DocumentChunksListedActionEvent::dispatch($document, $data, $chunks->total());

        return $chunks;
    }
}
