<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Support;

/**
 * An owner as a resolver found it: its label, and optionally owners of other
 * types it belongs to (a product line's manufacturer), added beside it.
 */
final readonly class ResolvedOwner
{
    /**
     * @param  list<array{type: string, key: string, label: string}>  $ancestors
     */
    public function __construct(
        public string $label,
        public array $ancestors = [],
    ) {}
}
