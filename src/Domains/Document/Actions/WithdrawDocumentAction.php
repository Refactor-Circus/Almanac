<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Actions;

use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentWithdrawingActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentWithdrawingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentWithdrawnActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Withdraw a document: it stops being published, and its chunks leave every
 * write target at once (the next ingest reconciles anything missed).
 */
final class WithdrawDocumentAction extends Action
{
    public function __construct(private readonly ChunkWriter $writer) {}

    protected function handle(DocumentModel $document): DocumentModel
    {
        $announced = [$document];

        DocumentWithdrawingActionEvent::dispatch(...$announced);

        try {
            $document = Tables::db()->transaction(function () use ($document): DocumentModel {
                $document->forceFill(['status' => DocumentStatus::Withdrawn])->save();

                return $document;
            });

            $this->writer->removeDocument($document);
        } catch (Throwable $exception) {
            DocumentWithdrawingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        DocumentWithdrawnActionEvent::dispatch($document);

        return $document->refresh();
    }
}
