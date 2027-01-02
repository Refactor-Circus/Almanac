<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Actions;

use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentVersionsListedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentVersionsListingActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentVersionsListingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * A document's content versions, newest first, with where each is in
 * ingest.
 */
final class ListDocumentVersionsAction extends Action
{
    /**
     * @return Collection<int, DocumentVersionModel>
     */
    protected function handle(DocumentModel $document): Collection
    {
        DocumentVersionsListingActionEvent::dispatch($document);

        try {
            $versions = DocumentVersionModel::query()->where('document_id', $document->id)->orderByDesc('id')->get();
        } catch (Throwable $exception) {
            DocumentVersionsListingFailedActionEvent::dispatch($exception, $document);

            throw $exception;
        }

        DocumentVersionsListedActionEvent::dispatch($document, $versions->count());

        return $versions;
    }
}
