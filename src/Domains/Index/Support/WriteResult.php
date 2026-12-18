<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Support;

/**
 * What one write of a document did to its write targets. `next` is the
 * ordinal to resume from when the write yielded, else null.
 */
final readonly class WriteResult
{
    public function __construct(
        public int $written = 0,
        public int $unchanged = 0,
        public int $removed = 0,
        public ?int $next = null,
    ) {}

    public function plus(self $other): self
    {
        return new self($this->written + $other->written, $this->unchanged + $other->unchanged, $this->removed + $other->removed, $other->next);
    }

    /**
     * @return array{written: int, unchanged: int, removed: int}
     */
    public function toArray(): array
    {
        return ['written' => $this->written, 'unchanged' => $this->unchanged, 'removed' => $this->removed];
    }
}
