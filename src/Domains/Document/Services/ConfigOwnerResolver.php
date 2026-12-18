<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Services;

use RefactorCircus\Almanac\Domains\Document\Contracts\OwnerResolver;
use RefactorCircus\Almanac\Domains\Document\Support\ResolvedOwner;

/**
 * The key is the label: for owners that are plain names.
 */
final class ConfigOwnerResolver implements OwnerResolver
{
    public function resolve(string $type, string $key, array $options): ?ResolvedOwner
    {
        return trim($key) === '' ? null : new ResolvedOwner($key);
    }
}
