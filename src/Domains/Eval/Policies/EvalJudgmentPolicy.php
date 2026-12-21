<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Almanac\Support\Policies\Policy;

/**
 * A judgment follows its set: changing it needs `judge`.
 */
class EvalJudgmentPolicy extends Policy
{
    public function view(Model $user, EvalJudgmentModel $record): bool
    {
        return $this->allowsOnParent($user, 'view', $record->evalQuery->set);
    }

    public function update(Model $user, EvalJudgmentModel $record): bool
    {
        return $this->allowsOnParent($user, 'judge', $record->evalQuery->set);
    }

    public function delete(Model $user, EvalJudgmentModel $record): bool
    {
        return $this->allowsOnParent($user, 'judge', $record->evalQuery->set);
    }
}
