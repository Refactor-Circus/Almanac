<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Library\Data\ExportMarkdownData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ExportMarkdownAction` threw after it announced
 * `MarkdownExportingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class MarkdownExportingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ExportMarkdownData $data,
    ) {}
}
