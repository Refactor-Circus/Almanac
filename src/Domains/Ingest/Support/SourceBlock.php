<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

/**
 * A parsed block as a chunker reads it: Tarmac's reference (`p3-b7`), page,
 * type (a Tarmac block type), text, box and heading level (1-6, when the
 * parser knows it). Imported Markdown has no refs.
 */
final readonly class SourceBlock
{
    /**
     * @param  array{left: float, top: float, width: float, height: float}|null  $box
     */
    public function __construct(
        public ?string $ref,
        public int $page,
        public string $type,
        public string $text,
        public ?array $box = null,
        public ?int $level = null,
    ) {}
}
