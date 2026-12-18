<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Index\Data\CompareGenerationsData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class GenerationsComparingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public CompareGenerationsData $data,
    ) {}
}
