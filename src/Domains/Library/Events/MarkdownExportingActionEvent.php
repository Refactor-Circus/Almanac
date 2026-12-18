<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Library\Data\ExportMarkdownData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

final class MarkdownExportingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ExportMarkdownData $data,
    ) {}
}
