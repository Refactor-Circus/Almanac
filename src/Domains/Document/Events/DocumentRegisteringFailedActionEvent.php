<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RegisterDocumentAction` threw after it announced
 * `DocumentRegisteringActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DocumentRegisteringFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public RegisterDocumentData $data,
    ) {}
}
