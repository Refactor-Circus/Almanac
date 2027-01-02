<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `PurgeDocumentAction` threw after it announced
 * `DocumentPurgingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DocumentPurgingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public string $document,
        public string $collection,
        public string $slug,
        public bool $purgeTarmac,
    ) {}
}
