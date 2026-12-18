<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Library\Data\ExportMarkdownData;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

final class MarkdownExportedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ExportMarkdownData $data,
        public int $written,
        public int $removed,
    ) {}
}
