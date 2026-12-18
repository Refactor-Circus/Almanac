<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Http\Requests;

use RefactorCircus\Almanac\Support\Authorization\AlmanacAbilities;
use RefactorCircus\Keystone\Http\Requests\Request as KeystoneRequest;

/**
 * Base of Almanac's HTTP requests: Keystone's, with the checks every domain
 * shares.
 */
abstract class Request extends KeystoneRequest
{
    /**
     * Whether the caller holds the ability configured under
     * `almanac.abilities.{key}`; everyone does while authorization is off.
     */
    protected function holds(string $key): bool
    {
        return $this->authorizer()->allows($this->user(), AlmanacAbilities::name($key));
    }
}
