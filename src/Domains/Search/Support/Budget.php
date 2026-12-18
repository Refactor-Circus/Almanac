<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

/**
 * The token budget of a retrieval (AC 53): passages are added in rank order
 * until the next would exceed it.
 */
final class Budget
{
    private int $spent = 0;

    public function __construct(public readonly int $limit) {}

    public function fits(int $tokens): bool
    {
        return $this->spent + max(0, $tokens) <= $this->limit;
    }

    public function spend(int $tokens): void
    {
        $this->spent += max(0, $tokens);
    }

    public function spent(): int
    {
        return $this->spent;
    }
}
