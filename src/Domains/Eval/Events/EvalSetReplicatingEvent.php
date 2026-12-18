<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The EvalSetModel `replicating` Eloquent event.
 */
final class EvalSetReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public EvalSetModel $set) {}

    public function model(): Model
    {
        return $this->set;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
