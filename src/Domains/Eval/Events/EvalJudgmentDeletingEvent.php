<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The EvalJudgmentModel `deleting` Eloquent event.
 */
final class EvalJudgmentDeletingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public EvalJudgmentModel $judgment) {}

    public function model(): Model
    {
        return $this->judgment;
    }

    public function hook(): string
    {
        return 'deleting';
    }
}
