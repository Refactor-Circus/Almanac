<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ShowDocumentAction` threw after it announced
 * `DocumentShowingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DocumentShowingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public DocumentModel $document,
    ) {}
}
