<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Services;

use RefactorCircus\Almanac\Domains\Ingest\Contracts\Chunker;
use RefactorCircus\Almanac\Domains\Ingest\Enums\BlockRole;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkPacker;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkSource;
use RefactorCircus\Almanac\Domains\Ingest\Support\PackedBlock;
use RefactorCircus\Almanac\Domains\Ingest\Support\SourceBlock;

/**
 * The default chunker (AC 25): reads Tarmac's blocks in reading order,
 * drops page headers and footers, and packs the rest by structure.
 *
 * A heading's level is the one Tarmac reports on the block (`landing-ai`
 * does). Without one, it comes from Markdown `#` marks a parser kept in the
 * text: `## Foo` is level 2, doubled marks such as `## ## Foo` count once;
 * a `title` block is level 1 and a `heading` block with neither is level 2.
 * A one-line text block that starts with marks is a heading too.
 */
final class StructuredChunker implements Chunker
{
    public function __construct(private readonly ChunkPacker $packer) {}

    public function chunk(ChunkSource $source): array
    {
        $blocks = [];

        foreach ($source->blocks as $block) {
            $packed = $this->pack($block);

            if ($packed !== null) {
                $blocks[] = $packed;
            }
        }

        return $this->packer->pack($source->title, $source->settings, $blocks);
    }

    private function pack(SourceBlock $block): ?PackedBlock
    {
        [$marks, $text] = self::heading($block->text);
        $level = $block->level ?? $marks;

        return match ($block->type) {
            'header', 'footer', 'marginalia', 'page_header', 'page_footer', 'page_number' => null,
            'title' => new PackedBlock(BlockRole::Heading, $text, $block->page, $block->ref, $block->box, $block->level ?? 1),
            'heading' => new PackedBlock(BlockRole::Heading, $text, $block->page, $block->ref, $block->box, $level ?? 2),
            'table' => new PackedBlock(BlockRole::Table, $block->text, $block->page, $block->ref, $block->box),
            'figure' => new PackedBlock(BlockRole::Figure, $block->text, $block->page, $block->ref, $block->box),
            'caption' => new PackedBlock(BlockRole::Caption, $block->text, $block->page, $block->ref, $block->box),
            'list' => new PackedBlock(BlockRole::List, $block->text, $block->page, $block->ref, $block->box),
            default => $level !== null && ! str_contains(trim($block->text), "\n")
                ? new PackedBlock(BlockRole::Heading, $text, $block->page, $block->ref, $block->box, $level)
                : new PackedBlock(BlockRole::Text, $block->text, $block->page, $block->ref, $block->box),
        };
    }

    /**
     * The level of a Markdown heading and its text without the marks, or a
     * null level when the text has none.
     *
     * @return array{0: int|null, 1: string}
     */
    public static function heading(string $text): array
    {
        $text = trim($text);
        $level = null;

        while (preg_match('/^(#{1,6})[ \t]+(.*)$/s', $text, $match) === 1) {
            $level ??= strlen($match[1]);
            $text = trim($match[2]);
        }

        return [$level, trim((string) preg_replace('/[ \t]+#+[ \t]*$/', '', $text))];
    }
}
