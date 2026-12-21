<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * Pre-parsed pages were chunked into a `chunked` version.
 */
final class DocumentPagesImportedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public DocumentModel $document,
        public DocumentVersionModel $version,
    ) {}
}
