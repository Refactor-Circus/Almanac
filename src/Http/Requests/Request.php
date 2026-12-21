<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Http\Requests;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Almanac\Support\Authorization\AlmanacAbilities;
use RefactorCircus\Almanac\Support\Concerns\FindsLibraryRecords;
use RefactorCircus\Keystone\Http\Requests\Request as KeystoneRequest;

/**
 * Base of Almanac's HTTP requests: Keystone's, with the checks and the
 * lookups every domain shares.
 */
abstract class Request extends KeystoneRequest
{
    use FindsLibraryRecords;

    /**
     * Whether the caller holds the ability configured under
     * `almanac.abilities.{key}`; everyone does while authorization is off.
     */
    protected function holds(string $key): bool
    {
        return $this->authorizer()->allows($this->user(), AlmanacAbilities::name($key));
    }

    /**
     * The caller. The search, retrieve and read routes drop `auth:api` while
     * `search.guests` is on, so a signed-in caller is read from the `api`
     * guard there.
     */
    protected function reader(): ?Authenticatable
    {
        return $this->user() ?? $this->user('api');
    }

    protected function isGuest(): bool
    {
        return $this->reader() === null;
    }
}
