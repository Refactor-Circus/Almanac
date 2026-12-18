<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use RefactorCircus\Almanac\Domains\Ingest\Enums\BlockRole;

/**
 * A block with its role decided, ready for the ChunkPacker. `level` is the
 * heading level (1-6) of a heading, else 0.
 */
final readonly class PackedBlock
{
    /**
     * @param  array{left: float, top: float, width: float, height: float}|null  $box
     */
    public function __construct(
        public BlockRole $role,
        public string $text,
        public int $page,
        public ?string $ref = null,
        public ?array $box = null,
        public int $level = 0,
    ) {}

    public function withText(string $text): self
    {
        return new self($this->role, $text, $this->page, $this->ref, $this->box, $this->level);
    }
}
