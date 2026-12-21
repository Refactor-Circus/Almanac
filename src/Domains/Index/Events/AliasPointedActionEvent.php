<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * The alias now serves the generation; `forced` when the eval gate was overridden.
 */
final class AliasPointedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public IndexGenerationModel $generation,
        public ?IndexGenerationModel $previous,
        public bool $forced,
    ) {}
}
