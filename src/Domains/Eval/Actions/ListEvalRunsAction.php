<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Actions;

use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunsListedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunsListingActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * A set's runs with their metrics, newest first (AC 75).
 */
final class ListEvalRunsAction extends Action
{
    /**
     * @return Collection<int, EvalRunModel>
     */
    protected function handle(EvalSetModel $set): Collection
    {
        EvalRunsListingActionEvent::dispatch($set);

        $runs = EvalRunModel::query()->with('generation')->where('eval_set_id', $set->id)->orderByDesc('id')->get();

        EvalRunsListedActionEvent::dispatch($set, $runs->count());

        return $runs;
    }
}
