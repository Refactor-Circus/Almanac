<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The IndexGenerationModel `replicating` Eloquent event.
 */
final class IndexGenerationReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public IndexGenerationModel $generation) {}

    public function model(): Model
    {
        return $this->generation;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
