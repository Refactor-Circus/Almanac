<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * A document was read. With the `search_id` the caller passed, it links the
 * read to the search that led to it: read-through, an implicit relevance
 * signal (AC 58, AC 76, B-12).
 */
final class DocumentReadActionEvent implements ActionFinishedEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  list<string>  $chunks  The chunk keys read, in reading order.
     */
    public function __construct(
        public ?string $searchId,
        public string $collection,
        public string $document,
        public array $chunks,
        public int $milliseconds,
        public ?Authenticatable $actor,
    ) {}
}
