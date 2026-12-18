<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Services;

use RefactorCircus\Almanac\Domains\Ingest\Contracts\Chunker;
use RefactorCircus\Almanac\Domains\Ingest\Enums\BlockRole;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkPacker;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkSource;
use RefactorCircus\Almanac\Domains\Ingest\Support\PackedBlock;

/**
 * The structured rules applied to Markdown (AC 26), for imported pages and
 * directory collections: `#` headings, pipe tables as tables, list runs as
 * lists, images as figures, fenced code kept whole, and pages from the page
 * map or from `<!-- page N -->` markers. Imported chunks carry no block refs.
 */
final class MarkdownChunker implements Chunker
{
    /** @var list<PackedBlock> */
    private array $blocks = [];

    /** @var list<string> */
    private array $buffer = [];

    private ?BlockRole $role = null;

    public function __construct(private readonly ChunkPacker $packer) {}

    public function chunk(ChunkSource $source): array
    {
        $blocks = [];
        $pages = $source->pages;
        ksort($pages);

        foreach ($pages as $page => $markdown) {
            array_push($blocks, ...$this->blocks($markdown, max(1, (int) $page)));
        }

        return $this->packer->pack($source->title, $source->settings, $blocks);
    }

    /**
     * @return list<PackedBlock>
     */
    private function blocks(string $markdown, int $page): array
    {
        $this->blocks = [];
        $this->buffer = [];
        $this->role = null;
        $fence = false;

        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $markdown)) as $line) {
            if ($fence) {
                $this->buffer[] = $line;
                $fence = preg_match('/^\s*(```|~~~)/', $line) !== 1;

                if (! $fence) {
                    $this->close($page);
                }

                continue;
            }

            if (preg_match('/^\s*<!--\s*page\s+(\d+)\s*-->\s*$/i', $line, $marker) === 1) {
                $this->close($page);
                $page = max(1, (int) $marker[1]);

                continue;
            }

            if (preg_match('/^\s*(```|~~~)/', $line) === 1) {
                $this->close($page);
                $this->role = BlockRole::Text;
                $this->buffer[] = $line;
                $fence = true;

                continue;
            }

            if (trim($line) === '') {
                $this->close($page);

                continue;
            }

            [$level, $heading] = StructuredChunker::heading($line);

            if ($level !== null) {
                $this->close($page);
                $this->blocks[] = new PackedBlock(BlockRole::Heading, $heading, $page, level: $level);

                continue;
            }

            if (preg_match('/^\s*!\[[^\]]*\]\([^)]*\)\s*$/', $line) === 1) {
                $this->close($page);
                $this->blocks[] = new PackedBlock(BlockRole::Figure, trim($line), $page);

                continue;
            }

            $role = match (true) {
                str_starts_with(ltrim($line), '|') => BlockRole::Table,
                preg_match('/^\s*([-*+]|\d+[.)])\s+/', $line) === 1 => BlockRole::List,
                $this->role === BlockRole::List && preg_match('/^\s{2,}\S/', $line) === 1 => BlockRole::List,
                default => BlockRole::Text,
            };

            if ($this->role !== null && $this->role !== $role) {
                $this->close($page);
            }

            $this->role = $role;
            $this->buffer[] = $line;
        }

        $this->close($page);

        return $this->blocks;
    }

    /**
     * End the block being read, if any.
     */
    private function close(int $page): void
    {
        if ($this->role !== null && trim(implode("\n", $this->buffer)) !== '') {
            $this->blocks[] = new PackedBlock($this->role, implode("\n", $this->buffer), $page);
        }

        $this->buffer = [];
        $this->role = null;
    }
}
