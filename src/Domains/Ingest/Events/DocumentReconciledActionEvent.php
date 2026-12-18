<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * An ingest reconciled one document; not audited (it happens on every ingest).
 */
final class DocumentReconciledActionEvent implements ActionFinishedEvent, UnauditedActionEvent
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, int|string>  $counts
     */
    public function __construct(
        public string $document,
        public string $outcome,
        public array $counts,
    ) {}
}
