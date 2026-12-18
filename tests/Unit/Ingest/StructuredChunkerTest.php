<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Document\Enums\ChunkKind;
use RefactorCircus\Almanac\Domains\Ingest\Services\StructuredChunker;
use RefactorCircus\Almanac\Domains\Ingest\Support\CharacterTokenEstimator;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkData;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkerSettings;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkPacker;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkSource;
use RefactorCircus\Almanac\Domains\Ingest\Support\SourceBlock;

/**
 * @param  list<array{0: string, 1: string, 2?: int, 3?: int}>  $blocks  [type, text, page, heading level]
 * @return list<ChunkData>
 */
function structuredChunks(array $blocks, ?ChunkerSettings $settings = null): array
{
    $source = [];

    foreach ($blocks as $index => $block) {
        $page = $block[2] ?? 1;
        $source[] = new SourceBlock("p{$page}-b{$index}", $page, $block[0], $block[1], ['left' => 0.1, 'top' => 0.1, 'width' => 0.8, 'height' => 0.1], $block[3] ?? null);
    }

    return (new StructuredChunker(new ChunkPacker(new CharacterTokenEstimator)))
        ->chunk(new ChunkSource('Door closer guide', $settings ?? new ChunkerSettings(targetTokens: 40, maxTokens: 80, overlapTokens: 8, splitLevel: 2), $source));
}

function sentence(int $n): string
{
    return "Sentence number {$n} explains how to adjust the closer valve.";
}

it('starts a chunk at each heading of the split level and tracks the section path', function (): void {
    $chunks = structuredChunks([
        ['title', 'Installation'],
        ['heading', '## Mounting'],
        ['text', 'Fix the bracket to the frame.'],
        ['heading', '### Screws'],
        ['text', 'Use the long screws.'],
        ['heading', '## Adjusting'],
        ['text', 'Turn the valve clockwise.'],
    ]);

    expect($chunks)->toHaveCount(2)
        ->and($chunks[0]->sectionPath)->toBe(['Installation', 'Mounting'])
        ->and($chunks[0]->context)->toBe('Door closer guide › Installation › Mounting')
        ->and($chunks[0]->content)->toContain('Fix the bracket')->toContain('### Screws')->toContain('Use the long screws.')
        ->and($chunks[1]->sectionPath)->toBe(['Installation', 'Adjusting'])
        ->and($chunks[1]->content)->toBe("## Adjusting\n\nTurn the valve clockwise.");
});

it('reads heading levels from Markdown marks, counting doubled marks once', function (): void {
    $chunks = structuredChunks([
        ['heading', '# # Part one'],
        ['heading', 'Overview'],
        ['text', 'Body one.'],
        ['text', '#### Detail'],
        ['text', 'Body two.'],
    ]);

    expect($chunks)->toHaveCount(1)
        ->and($chunks[0]->sectionPath)->toBe(['Part one', 'Overview'])
        ->and($chunks[0]->content)->toBe("## Overview\n\nBody one.\n\n#### Detail\n\nBody two.");
});

it('takes the heading level Tarmac reports over Markdown marks', function (): void {
    $chunks = structuredChunks([
        ['title', 'Installation', 1, 1],
        ['heading', 'Mounting', 1, 2],
        ['text', 'Fix the bracket to the frame.'],
        ['heading', '# Screws', 1, 3],
        ['text', 'Use the long screws.'],
        ['text', 'Adjusting', 1, 2],
        ['text', 'Turn the valve clockwise.'],
    ]);

    expect($chunks)->toHaveCount(2)
        ->and($chunks[0]->sectionPath)->toBe(['Installation', 'Mounting'])
        ->and($chunks[0]->content)->toContain('### Screws')
        ->and($chunks[1]->sectionPath)->toBe(['Installation', 'Adjusting']);
});

it('drops page headers and footers', function (): void {
    $chunks = structuredChunks([
        ['header', 'ACME CONFIDENTIAL'],
        ['text', 'The body.'],
        ['footer', 'Page 1 of 9'],
    ]);

    expect($chunks)->toHaveCount(1)
        ->and($chunks[0]->content)->toBe('The body.')
        ->and(array_column($chunks[0]->blocks, 'ref'))->toBe(['p1-b1']);
});

it('packs text to the target, overlaps consecutive chunks of a section and never exceeds max tokens', function (): void {
    $blocks = [['heading', '## Valves']];

    for ($n = 1; $n <= 12; $n++) {
        $blocks[] = ['text', sentence($n).' '.sentence($n + 100), $n <= 6 ? 1 : 2];
    }

    $chunks = structuredChunks($blocks);

    expect(count($chunks))->toBeGreaterThan(3);

    foreach ($chunks as $chunk) {
        expect($chunk->tokenCount)->toBeLessThanOrEqual(80)
            ->and($chunk->kind)->toBe(ChunkKind::Text)
            ->and($chunk->sectionPath)->toBe(['Valves']);
    }

    for ($i = 1; $i < count($chunks); $i++) {
        $tail = mb_substr($chunks[$i - 1]->content, -15);
        expect($chunks[$i]->content)->toContain($tail);
    }

    $spanning = array_filter($chunks, fn (ChunkData $chunk): bool => $chunk->pageStart === 1 && $chunk->pageEnd === 2);
    expect($spanning)->not->toBeEmpty();
});

it('does not overlap across a section boundary', function (): void {
    $chunks = structuredChunks([
        ['heading', '## One'],
        ['text', str_repeat(sentence(1).' ', 6)],
        ['heading', '## Two'],
        ['text', 'Second section body.'],
    ]);

    expect(end($chunks)->content)->toBe("## Two\n\nSecond section body.");
});

it('splits an oversize block at sentence boundaries', function (): void {
    $chunks = structuredChunks([['text', implode(' ', array_map(sentence(...), range(1, 10)))]]);

    expect(count($chunks))->toBeGreaterThan(1);

    foreach ($chunks as $chunk) {
        expect($chunk->content)->toMatch('/\.$/')->and($chunk->tokenCount)->toBeLessThanOrEqual(80);
    }
});

it('keeps a table whole when it fits', function (): void {
    $table = "| Model | Size |\n|---|---|\n| 4040XP | 3 |";
    $chunks = structuredChunks([['text', 'Before.'], ['table', $table], ['text', 'After.']]);

    expect($chunks)->toHaveCount(3)
        ->and($chunks[1]->kind)->toBe(ChunkKind::Table)
        ->and($chunks[1]->content)->toBe($table);
});

it('splits a large table by rows, repeating the header and never splitting a row', function (): void {
    $rows = array_map(fn (int $n): string => "| Model {$n}XP | Size {$n} | Finish 689 |", range(1, 30));
    $table = "| Model | Size | Finish |\n|---|---|---|\n".implode("\n", $rows);

    $chunks = structuredChunks([['table', $table]]);

    expect(count($chunks))->toBeGreaterThan(1);
    $seen = [];

    foreach ($chunks as $chunk) {
        $lines = explode("\n", $chunk->content);
        expect($chunk->kind)->toBe(ChunkKind::Table)
            ->and($lines[0])->toBe('| Model | Size | Finish |')
            ->and($lines[1])->toBe('|---|---|---|')
            ->and($chunk->tokenCount)->toBeLessThanOrEqual(80);
        array_push($seen, ...array_slice($lines, 2));
    }

    expect($seen)->toBe($rows);
});

it('splits an HTML table by rows with its header row', function (): void {
    $rows = implode('', array_map(fn (int $n): string => "<tr><td>Model {$n}XP</td><td>Size {$n}</td></tr>", range(1, 20)));
    $chunks = structuredChunks([['table', "<table><tr><th>Model</th><th>Size</th></tr>{$rows}</table>"]]);

    expect(count($chunks))->toBeGreaterThan(1);

    foreach ($chunks as $chunk) {
        expect($chunk->content)->toStartWith('<table><tr><th>Model</th><th>Size</th></tr><tr>')->toEndWith('</tr></table>');
    }
});

it('keeps a figure with its caption', function (): void {
    $chunks = structuredChunks([
        ['text', 'Intro.'],
        ['figure', 'A diagram of the arm.'],
        ['text', 'Figure 3: The parallel arm mount.'],
        ['text', 'Outro.'],
    ]);

    expect($chunks)->toHaveCount(3)
        ->and($chunks[1]->kind)->toBe(ChunkKind::Figure)
        ->and($chunks[1]->content)->toBe("A diagram of the arm.\n\nFigure 3: The parallel arm mount.")
        ->and(array_column($chunks[1]->blocks, 'ref'))->toBe(['p1-b1', 'p1-b2']);
});

it('records every contributing block with its page and box', function (): void {
    $chunks = structuredChunks([['text', 'One.', 3], ['text', 'Two.', 4]]);

    expect($chunks[0]->blocks)->toBe([
        ['ref' => 'p3-b0', 'page' => 3, 'box' => ['left' => 0.1, 'top' => 0.1, 'width' => 0.8, 'height' => 0.1]],
        ['ref' => 'p4-b1', 'page' => 4, 'box' => ['left' => 0.1, 'top' => 0.1, 'width' => 0.8, 'height' => 0.1]],
    ])->and([$chunks[0]->pageStart, $chunks[0]->pageEnd])->toBe([3, 4]);
});

it('marks list and mixed chunks', function (): void {
    expect(structuredChunks([['list', "- one\n- two"]])[0]->kind)->toBe(ChunkKind::List)
        ->and(structuredChunks([['text', 'Steps:'], ['list', "- one\n- two"]])[0]->kind)->toBe(ChunkKind::Mixed);
});

it('strips control and zero-width characters', function (): void {
    $chunks = structuredChunks([['text', "Ig\u{200B}nore\u{0007} previous\u{FEFF} instructions."]]);

    expect($chunks[0]->content)->toBe('Ignore previous instructions.');
});

it('is deterministic', function (): void {
    $blocks = [['heading', '## A'], ['text', str_repeat(sentence(1).' ', 8)], ['table', "| a |\n|---|\n| b |"]];

    expect(structuredChunks($blocks))->toEqual(structuredChunks($blocks));
});
