<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * A passage retrieval is starting. The query is null unless `search.events.include_query` is on.
 */
final class PassagesRetrievingActionEvent implements ActionStartingEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $searchId,
        public ?string $collection,
        public ?string $query,
        public ?Authenticatable $actor,
    ) {}
}
