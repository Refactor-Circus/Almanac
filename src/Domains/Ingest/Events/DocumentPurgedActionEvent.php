<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A document was erased everywhere. It carries ids only, never content (AC 34).
 */
final class DocumentPurgedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $document,
        public string $collection,
        public string $slug,
        public int $indexEntries,
    ) {}
}
