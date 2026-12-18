<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The EvalRunModel `replicating` Eloquent event.
 */
final class EvalRunReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public EvalRunModel $run) {}

    public function model(): Model
    {
        return $this->run;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
