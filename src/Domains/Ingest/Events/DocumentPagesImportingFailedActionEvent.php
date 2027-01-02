<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Ingest\Data\ImportDocumentPagesData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ImportDocumentPagesAction` threw after it announced
 * `DocumentPagesImportingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class DocumentPagesImportingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public DocumentModel $document,
        public ImportDocumentPagesData $data,
    ) {}
}
