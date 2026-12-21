<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use RefactorCircus\Almanac\Domains\Document\Enums\ChunkKind;

/**
 * One chunk as a chunker made it, before it is keyed and stored. Its token
 * count covers what is embedded: the context, a blank line and the content.
 */
final readonly class ChunkData
{
    /**
     * @param  list<string>  $sectionPath
     * @param  list<array{ref: string, page: int, box: array{left: float, top: float, width: float, height: float}|null}>  $blocks
     */
    public function __construct(
        public string $content,
        public string $context,
        public int $tokenCount,
        public int $pageStart,
        public int $pageEnd,
        public array $sectionPath,
        public ChunkKind $kind,
        public array $blocks,
    ) {}

    public function withText(string $content, string $context): self
    {
        return new self($content, $context, $this->tokenCount, $this->pageStart, $this->pageEnd, $this->sectionPath, $this->kind, $this->blocks);
    }
}
