<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class GenerationCreatingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ?string $note,
        public bool $point,
    ) {}
}
