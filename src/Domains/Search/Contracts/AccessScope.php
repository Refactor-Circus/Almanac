<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Almanac\Domains\Search\Support\AccessFilter;

/**
 * Turns the actor (null for a guest) into what they may read. Bound from
 * `almanac.access.scope`; every retrieval path asks it through ScopedQuery.
 */
interface AccessScope
{
    public function for(?Authenticatable $actor): AccessFilter;
}
