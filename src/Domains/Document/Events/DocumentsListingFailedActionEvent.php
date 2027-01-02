<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListDocumentsAction` threw after it announced
 * `DocumentsListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DocumentsListingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ListDocumentsData $data,
    ) {}
}
