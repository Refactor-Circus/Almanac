<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListEvalSetsAction` threw after it announced
 * `EvalSetsListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class EvalSetsListingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
    ) {}
}
