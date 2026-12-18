<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class EvalRunExportingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public EvalRunModel $run,
    ) {}
}
