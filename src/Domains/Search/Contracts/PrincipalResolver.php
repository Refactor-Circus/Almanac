<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The opaque access tokens an actor holds (`user:…`, `role:…`, `team:…`),
 * matched against a restricted document's principals (D-017, Q15).
 */
interface PrincipalResolver
{
    /**
     * @return list<string>
     */
    public function principals(Authenticatable $actor): array;
}
