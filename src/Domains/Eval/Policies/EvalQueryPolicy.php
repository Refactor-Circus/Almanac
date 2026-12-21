<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;
use RefactorCircus\Almanac\Support\Policies\Policy;

/**
 * A query follows its set's policy.
 */
class EvalQueryPolicy extends Policy
{
    public function view(Model $user, EvalQueryModel $record): bool
    {
        return $this->allowsOnParent($user, 'view', $record->set);
    }

    public function update(Model $user, EvalQueryModel $record): bool
    {
        return $this->allowsOnParent($user, 'update', $record->set);
    }

    public function delete(Model $user, EvalQueryModel $record): bool
    {
        return $this->allowsOnParent($user, 'update', $record->set);
    }
}
