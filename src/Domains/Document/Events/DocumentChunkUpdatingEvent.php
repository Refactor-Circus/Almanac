<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The DocumentChunkModel `updating` Eloquent event.
 */
final class DocumentChunkUpdatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public DocumentChunkModel $chunk) {}

    public function model(): Model
    {
        return $this->chunk;
    }

    public function hook(): string
    {
        return 'updating';
    }
}
