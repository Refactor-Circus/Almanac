<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `CreateGenerationAction` threw after it announced
 * `GenerationCreatingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class GenerationCreatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ?string $note,
        public bool $point,
    ) {}
}
