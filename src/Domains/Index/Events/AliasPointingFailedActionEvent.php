<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `PointAliasAction` threw after it announced `AliasPointingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class AliasPointingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public IndexGenerationModel $generation,
        public ?IndexGenerationModel $previous,
        public bool $forced,
    ) {}
}
