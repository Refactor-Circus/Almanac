<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Eval\Data\ImportEvalSetData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ImportEvalSetAction` threw after it announced
 * `EvalSetImportingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class EvalSetImportingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ImportEvalSetData $data,
    ) {}
}
