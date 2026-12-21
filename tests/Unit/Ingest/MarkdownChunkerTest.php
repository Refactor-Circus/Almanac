<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Document\Enums\ChunkKind;
use RefactorCircus\Almanac\Domains\Ingest\Services\MarkdownChunker;
use RefactorCircus\Almanac\Domains\Ingest\Support\CharacterTokenEstimator;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkData;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkerSettings;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkPacker;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkSource;

/**
 * @param  array<int, string>  $pages
 * @return list<ChunkData>
 */
function markdownChunks(array $pages): array
{
    return (new MarkdownChunker(new ChunkPacker(new CharacterTokenEstimator)))
        ->chunk(new ChunkSource('Handbook', new ChunkerSettings(targetTokens: 60, maxTokens: 120, overlapTokens: 8, splitLevel: 2, chunker: 'markdown'), pages: $pages));
}

it('chunks by Markdown headings with the section path', function (): void {
    $chunks = markdownChunks([1 => "# Handbook\n\n## Leave\n\nTake leave.\n\n## Pay\n\nGet paid."]);

    expect($chunks)->toHaveCount(2)
        ->and($chunks[0]->sectionPath)->toBe(['Handbook', 'Leave'])
        ->and($chunks[0]->context)->toBe('Handbook › Handbook › Leave')
        ->and($chunks[1]->content)->toBe("## Pay\n\nGet paid.")
        ->and($chunks[0]->blocks)->toBe([]);
});

it('takes pages from the page map and from page markers', function (): void {
    $mapped = markdownChunks([2 => 'Page two text.', 3 => 'Page three text.']);
    $marked = markdownChunks([1 => "Intro.\n\n<!-- page 5 -->\n\nLater."]);

    expect([$mapped[0]->pageStart, $mapped[0]->pageEnd])->toBe([2, 3])
        ->and([$marked[0]->pageStart, $marked[0]->pageEnd])->toBe([1, 5]);
});

it('reads pipe tables as tables and list runs as lists', function (): void {
    $chunks = markdownChunks([1 => "Some text.\n\n| a | b |\n|---|---|\n| 1 | 2 |\n\n- one\n- two\n  continued"]);

    expect($chunks)->toHaveCount(3)
        ->and($chunks[1]->kind)->toBe(ChunkKind::Table)
        ->and($chunks[1]->content)->toBe("| a | b |\n|---|---|\n| 1 | 2 |")
        ->and($chunks[2]->kind)->toBe(ChunkKind::List)
        ->and($chunks[2]->content)->toBe("- one\n- two\n  continued");
});

it('keeps an image with its caption line', function (): void {
    $chunks = markdownChunks([1 => "![Arm](arm.png)\n\n*Figure 1: The arm.*"]);

    expect($chunks)->toHaveCount(1)
        ->and($chunks[0]->kind)->toBe(ChunkKind::Figure)
        ->and($chunks[0]->content)->toBe("![Arm](arm.png)\n\n*Figure 1: The arm.*");
});

it('keeps fenced code whole, headings inside it included', function (): void {
    $chunks = markdownChunks([1 => "```\n# not a heading\ncode\n```"]);

    expect($chunks)->toHaveCount(1)->and($chunks[0]->sectionPath)->toBe([]);
});
