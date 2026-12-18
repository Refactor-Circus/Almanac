<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentTermModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The DocumentTermModel `replicating` Eloquent event.
 */
final class DocumentTermReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public DocumentTermModel $term) {}

    public function model(): Model
    {
        return $this->term;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
