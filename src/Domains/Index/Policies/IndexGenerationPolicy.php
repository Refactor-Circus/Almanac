<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Policies;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Support\Policies\Policy;

/**
 * Generations are operator records: every action needs `manage_indexes`.
 */
class IndexGenerationPolicy extends Policy
{
    public function viewAny(Model $user): bool
    {
        return $this->holds($user, 'manage_indexes');
    }

    public function view(Model $user, IndexGenerationModel $generation): bool
    {
        return $this->holds($user, 'manage_indexes');
    }

    public function create(Model $user): bool
    {
        return $this->holds($user, 'manage_indexes');
    }

    public function update(Model $user, IndexGenerationModel $generation): bool
    {
        return $this->holds($user, 'manage_indexes');
    }

    public function delete(Model $user, IndexGenerationModel $generation): bool
    {
        return $this->holds($user, 'manage_indexes');
    }
}
