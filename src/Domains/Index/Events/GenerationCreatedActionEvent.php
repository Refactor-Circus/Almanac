<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

final class GenerationCreatedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public IndexGenerationModel $generation,
    ) {}
}
