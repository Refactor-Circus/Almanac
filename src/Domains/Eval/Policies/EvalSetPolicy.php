<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Support\Policies\Policy;

/**
 * Eval sets: reading and running need `run_evals`; judging needs `judge`.
 */
class EvalSetPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return $this->holds($user, 'run_evals') || $this->holds($user, 'judge');
    }

    public function view(Model $user, EvalSetModel $set): bool
    {
        return $this->viewAny($user);
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'run_evals');
    }

    public function update(Model $user, EvalSetModel $set): bool
    {
        return $this->holds($user, 'run_evals');
    }

    public function delete(Model $user, EvalSetModel $set): bool
    {
        return $this->holds($user, 'run_evals');
    }

    public function run(Model $user, EvalSetModel $set): bool
    {
        return $this->holds($user, 'run_evals');
    }

    public function judge(Model $user, EvalSetModel $set): bool
    {
        return $this->holds($user, 'judge');
    }
}
