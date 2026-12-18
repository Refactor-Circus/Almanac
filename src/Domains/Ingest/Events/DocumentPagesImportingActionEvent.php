<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Ingest\Data\ImportDocumentPagesData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * Fired before pre-parsed pages are chunked into a version.
 */
final class DocumentPagesImportingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public DocumentModel $document,
        public ImportDocumentPagesData $data,
    ) {}
}
