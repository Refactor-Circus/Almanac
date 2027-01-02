<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `RetireGenerationAction` threw after it announced
 * `GenerationRetiringActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class GenerationRetiringFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public IndexGenerationModel $generation,
        public bool $delete,
    ) {}
}
