<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Eval\Data\RecordJudgmentsData;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RecordJudgmentsAction` threw after it announced
 * `JudgmentsRecordingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class JudgmentsRecordingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public EvalSetModel $set,
        public RecordJudgmentsData $data,
    ) {}
}
