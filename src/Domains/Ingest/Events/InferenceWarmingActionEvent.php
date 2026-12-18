<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * Fired before the inference endpoints are warmed.
 */
final class InferenceWarmingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;
}
