<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A version's chunks were written; not audited (it happens on every ingest).
 */
final class DocumentChunksWrittenActionEvent implements ActionFinishedEvent, UnauditedActionEvent
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array{written: int, unchanged: int, removed: int}  $result
     */
    public function __construct(
        public string $document,
        public string $versionKey,
        public array $result,
    ) {}
}
