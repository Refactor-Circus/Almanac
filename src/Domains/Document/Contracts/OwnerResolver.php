<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Contracts;

use RefactorCircus\Almanac\Domains\Document\Support\ResolvedOwner;

/**
 * Resolves a typed owner reference (D-005) to its label, or null when the
 * key names nothing. A host binds its own for owners that live in another
 * package.
 */
interface OwnerResolver
{
    /**
     * @param  array<string, mixed>  $options  The owner type's config.
     */
    public function resolve(string $type, string $key, array $options): ?ResolvedOwner;
}
