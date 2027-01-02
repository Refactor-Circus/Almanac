<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ReconcileDocumentAction` threw after it announced
 * `DocumentReconcilingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class DocumentReconcilingFailedActionEvent implements ActionFailedEvent, UnauditedActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public string $document,
        public bool $reparse,
        public bool $rechunk,
    ) {}
}
