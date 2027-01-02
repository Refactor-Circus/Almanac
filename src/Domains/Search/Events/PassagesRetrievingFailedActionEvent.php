<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RetrievePassagesAction` threw after it announced
 * `PassagesRetrievingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class PassagesRetrievingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public string $searchId,
        public ?string $collection,
        public ?string $query,
        public ?Authenticatable $actor,
    ) {}
}
