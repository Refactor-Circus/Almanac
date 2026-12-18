<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Support\Policies\Policy;

/**
 * A run follows its set's policy.
 */
class EvalRunPolicy extends Policy
{
    public function view(Model $user, EvalRunModel $record): bool
    {
        return $this->allowsOnParent($user, 'view', $record->set);
    }

    public function update(Model $user, EvalRunModel $record): bool
    {
        return $this->allowsOnParent($user, 'update', $record->set);
    }

    public function delete(Model $user, EvalRunModel $record): bool
    {
        return $this->allowsOnParent($user, 'update', $record->set);
    }
}
