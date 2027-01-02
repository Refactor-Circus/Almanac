<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Actions;

use RefactorCircus\Almanac\Domains\Document\Events\DocumentShowingActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentShowingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentShownActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Show a document with its owners and terms.
 */
final class ShowDocumentAction extends Action
{
    protected function handle(DocumentModel $document): DocumentModel
    {
        DocumentShowingActionEvent::dispatch($document);

        try {
            $document->loadMissing(['owners', 'terms']);
        } catch (Throwable $exception) {
            DocumentShowingFailedActionEvent::dispatch($exception, $document);

            throw $exception;
        }

        DocumentShownActionEvent::dispatch($document);

        return $document;
    }
}
