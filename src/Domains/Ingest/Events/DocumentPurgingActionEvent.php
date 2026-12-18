<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * Fired before a document is erased. It carries ids only, never content.
 */
final class DocumentPurgingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $document,
        public string $collection,
        public string $slug,
        public bool $purgeTarmac,
    ) {}
}
