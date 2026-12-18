<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Search\Data\ReadDocumentData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * A read of a chunk, page or section is starting.
 */
final class DocumentReadingActionEvent implements ActionStartingEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ReadDocumentData $data,
        public ?Authenticatable $actor,
    ) {}
}
