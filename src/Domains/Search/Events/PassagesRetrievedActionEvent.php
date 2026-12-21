<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * A passage retrieval answered. It carries the `search_id` a later read can name (implicit feedback,
 * AC 58, B-12), and the query only while `search.events.include_query` is
 * on (a privacy choice). Keen does not record searches (D-010).
 */
final class PassagesRetrievedActionEvent implements ActionFinishedEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, list<string>>  $filters  The filter values that ran, by field key.
     * @param  list<string>  $documents  The returned document slugs, in rank order.
     * @param  list<string>  $chunks  The returned chunk keys, in rank order.
     */
    public function __construct(
        public string $searchId,
        public string $collection,
        public string $mode,
        public bool $reranked,
        public ?string $query,
        public array $filters,
        public int $resultCount,
        public array $documents,
        public array $chunks,
        public int $milliseconds,
        public ?Authenticatable $actor,
    ) {}
}
