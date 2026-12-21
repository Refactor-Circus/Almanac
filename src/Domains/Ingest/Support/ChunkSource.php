<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

/**
 * What a chunker reads: the document's title and settings, and either its
 * parsed blocks in reading order (from Tarmac) or its pages of Markdown
 * (1-based page => Markdown, for imported pages and directory files).
 */
final readonly class ChunkSource
{
    /**
     * @param  list<SourceBlock>  $blocks
     * @param  array<int, string>  $pages
     */
    public function __construct(
        public string $title,
        public ChunkerSettings $settings,
        public array $blocks = [],
        public array $pages = [],
    ) {}
}
