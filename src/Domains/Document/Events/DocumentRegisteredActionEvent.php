<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

final class DocumentRegisteredActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public DocumentModel $document,
    ) {}
}
