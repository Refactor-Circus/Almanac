<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Actions;

use RefactorCircus\Almanac\Domains\Document\Events\DocumentShowingActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentShownActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Show a document with its owners and terms.
 */
final class ShowDocumentAction extends Action
{
    protected function handle(DocumentModel $document): DocumentModel
    {
        DocumentShowingActionEvent::dispatch($document);

        $document->loadMissing(['owners', 'terms']);

        DocumentShownActionEvent::dispatch($document);

        return $document;
    }
}
