<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Search\Contracts\PrincipalResolver;

/**
 * `user:{morph}:{key}` for the actor, plus `role:{name}` for each role name
 * the user model reports through `getRoleNames()` when it has that method
 * (the common role-package convention). Bind your own for teams or groups.
 */
final class DefaultPrincipalResolver implements PrincipalResolver
{
    public function principals(Authenticatable $actor): array
    {
        $type = $actor instanceof Model ? $actor->getMorphClass() : 'user';
        $identifier = $actor->getAuthIdentifier();
        $principals = ['user:'.$type.':'.(is_scalar($identifier) ? (string) $identifier : '')];

        $roles = method_exists($actor, 'getRoleNames') ? $actor->getRoleNames() : [];

        foreach (is_iterable($roles) ? $roles : [] as $role) {
            if (is_string($role) && $role !== '') {
                $principals[] = 'role:'.$role;
            }
        }

        return array_values(array_unique($principals));
    }
}
