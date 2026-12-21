<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Support\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Support\Authorization\AlmanacAbilities;
use RefactorCircus\Keystone\Policies\Policy as KeystonePolicy;

/**
 * Shared checks of Almanac's bundled policies: each asks a Almanac ability (by
 * the name in `almanac.abilities`) of the bound `Permissions`.
 */
abstract class Policy extends KeystonePolicy
{
    /**
     * Whether the user holds the ability configured under
     * `almanac.abilities.{key}`. A user model that is not `Authenticatable`
     * holds none.
     */
    protected function holds(Model $user, string $key): bool
    {
        return $user instanceof Authenticatable && $this->allowsAbility($user, AlmanacAbilities::name($key));
    }

    /**
     * Whether the user may do something to the record a child belongs to:
     * a version's document, a chunk's version.
     */
    protected function allowsOnParent(?Model $user, string $ability, Model $parent): bool
    {
        if ($user === null) {
            return $this->allowsOn(null, $ability, $parent);
        }

        return $user instanceof Authenticatable && $this->allowsOn($user, $ability, $parent);
    }
}
