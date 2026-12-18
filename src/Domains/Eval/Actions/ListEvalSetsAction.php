<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Actions;

use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalSetsListedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalSetsListingActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Every eval set with its query count, by slug.
 */
final class ListEvalSetsAction extends Action
{
    /**
     * @return Collection<int, EvalSetModel>
     */
    protected function handle(): Collection
    {
        EvalSetsListingActionEvent::dispatch();

        $sets = EvalSetModel::query()->withCount('queries')->orderBy('slug')->get();

        EvalSetsListedActionEvent::dispatch($sets->count());

        return $sets;
    }
}
