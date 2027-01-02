<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Search\Data\ReadDocumentData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ReadDocumentAction` threw after it announced
 * `DocumentReadingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DocumentReadingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ReadDocumentData $data,
        public ?Authenticatable $actor,
    ) {}
}
