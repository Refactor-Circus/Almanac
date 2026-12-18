<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

final class EvalRanActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public EvalRunModel $run,
    ) {}
}
