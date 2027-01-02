<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Actions;

use RefactorCircus\Almanac\Domains\Document\Events\DocumentDeletedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentDeletingActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentDeletingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Soft-delete a document. Its chunks leave every write target at once; the
 * prune flow erases the row after the retention period, and PurgeDocument
 * erases it now.
 */
final class DeleteDocumentAction extends Action
{
    public function __construct(private readonly ChunkWriter $writer) {}

    protected function handle(DocumentModel $document): void
    {
        DocumentDeletingActionEvent::dispatch($document);

        try {
            Tables::db()->transaction(function () use ($document): void {
                $document->delete();
            });

            $this->writer->removeDocument($document);
        } catch (Throwable $exception) {
            DocumentDeletingFailedActionEvent::dispatch($exception, $document);

            throw $exception;
        }

        DocumentDeletedActionEvent::dispatch($document);
    }
}
