<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * The endpoints warmed: endpoint id => whether it answered.
 */
final class InferenceWarmedActionEvent implements ActionFinishedEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, bool>  $endpoints
     */
    public function __construct(
        public bool $ready,
        public array $endpoints,
    ) {}
}
