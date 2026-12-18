<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use RefactorCircus\Almanac\Domains\Document\Enums\ChunkKind;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\TokenEstimator;
use RefactorCircus\Almanac\Domains\Ingest\Enums\BlockRole;

/**
 * The packing rules both chunkers share (AC 25, 26): a heading of level
 * `split_level` or above starts a new chunk; text and list blocks are packed
 * to about `target_tokens`, oversize blocks split at sentence boundaries;
 * consecutive text chunks of one section overlap by `overlap_tokens`; a
 * table stays whole when it fits `max_tokens`, else it is split by rows
 * with its header row repeated; a figure keeps its caption. No chunk's
 * embedded text (context, blank line, content) exceeds `max_tokens`.
 *
 * Control and zero-width characters are stripped from every block, so
 * nothing invisible reaches an agent (AC 59).
 */
final class ChunkPacker
{
    /**
     * A text block that captions the figure before it.
     */
    private const string CAPTION = '/^[*_\s]*(figure|fig\.|image|diagram|photo|chart|illustration|exhibit)\b/iu';

    /**
     * Control characters (but tab and newline), bidi controls and zero-width characters.
     */
    private const string INVISIBLE = '/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}\x{00AD}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2064}\x{FEFF}]/u';

    private string $title = '';

    private ChunkerSettings $settings;

    /** @var list<array{level: int, title: string}> */
    private array $path = [];

    /** @var list<ChunkData> */
    private array $chunks = [];

    /** @var list<array{text: string, overlap: bool}> */
    private array $parts = [];

    /** @var list<PackedBlock> */
    private array $partBlocks = [];

    /** @var array<string, true> */
    private array $roles = [];

    private bool $substantive = false;

    /** @var list<string> */
    private array $chunkPath = [];

    public function __construct(private readonly TokenEstimator $tokens)
    {
        $this->settings = new ChunkerSettings;
    }

    /**
     * @param  list<PackedBlock>  $blocks  In reading order.
     * @return list<ChunkData>
     */
    public function pack(string $title, ChunkerSettings $settings, array $blocks): array
    {
        $this->title = self::clean($title);
        $this->settings = $settings;
        $this->path = [];
        $this->chunks = [];
        $this->reset();

        $blocks = array_values(array_filter(
            array_map(fn (PackedBlock $block): PackedBlock => $block->withText(self::clean($block->text)), $blocks),
            fn (PackedBlock $block): bool => $block->text !== '',
        ));

        for ($index = 0, $count = count($blocks); $index < $count; $index++) {
            $block = $blocks[$index];

            if ($block->role === BlockRole::Figure) {
                $caption = $this->caption($blocks[$index + 1] ?? null) ? $blocks[++$index] : null;
                $this->figure($block, $caption);

                continue;
            }

            match ($block->role) {
                BlockRole::Heading => $this->heading($block),
                BlockRole::Table => $this->table($block),
                default => $this->text($block),
            };
        }

        $this->flush(false);

        return $this->chunks;
    }

    /**
     * Strip invisible characters and surrounding whitespace.
     */
    public static function clean(string $text): string
    {
        return trim((string) preg_replace(self::INVISIBLE, '', str_replace(["\r\n", "\r"], "\n", $text)));
    }

    private function caption(?PackedBlock $block): bool
    {
        return $block !== null && ($block->role === BlockRole::Caption || ($block->role === BlockRole::Text && preg_match(self::CAPTION, $block->text) === 1));
    }

    private function heading(PackedBlock $block): void
    {
        $level = max(1, min(6, $block->level));

        if ($level <= $this->settings->splitLevel) {
            $this->flush(false);
        }

        while ($this->path !== [] && $this->path[array_key_last($this->path)]['level'] >= $level) {
            array_pop($this->path);
        }

        $this->path[] = ['level' => $level, 'title' => $block->text];

        if (! $this->substantive) {
            $this->chunkPath = $this->titles();
        }

        $this->parts[] = ['text' => str_repeat('#', $level).' '.$block->text, 'overlap' => false];
        $this->partBlocks[] = $block;
    }

    private function text(PackedBlock $block): void
    {
        $budget = $this->budget($this->substantive ? $this->chunkPath : $this->titles());

        foreach ($this->tokens->estimate($block->text) > $budget ? $this->sentences($block->text, $budget) : [$block->text] as $piece) {
            $this->append($piece, $block);
        }
    }

    private function append(string $piece, PackedBlock $block): void
    {
        if (! $this->substantive) {
            $this->chunkPath = $this->titles();
        }

        if ($this->parts !== [] && ! $this->fits($piece)) {
            if ($this->substantive) {
                $this->flush(true);
            }

            if (! $this->fits($piece)) {
                $this->parts = array_values(array_filter($this->parts, fn (array $part): bool => ! $part['overlap']));
            }
        }

        $this->parts[] = ['text' => $piece, 'overlap' => false];
        $this->partBlocks[] = $block;
        $this->roles[$block->role === BlockRole::List ? 'list' : 'text'] = true;
        $this->substantive = true;
    }

    private function fits(string $piece): bool
    {
        $content = implode("\n\n", [...array_column($this->parts, 'text'), $piece]);

        return $this->tokens->estimate($content) <= $this->budget($this->chunkPath);
    }

    /**
     * Emit the packed text as a chunk. Carrying overlap starts the next chunk
     * with the tail of this one; only a size split inside a section does.
     */
    private function flush(bool $carryOverlap): void
    {
        if (! $this->substantive) {
            $this->reset();

            return;
        }

        $content = implode("\n\n", array_column($this->parts, 'text'));
        $kind = match (true) {
            isset($this->roles['list'], $this->roles['text']) => ChunkKind::Mixed,
            isset($this->roles['list']) => ChunkKind::List,
            default => ChunkKind::Text,
        };

        $this->emit($content, $this->partBlocks, $kind, $this->chunkPath);

        $last = end($this->partBlocks);
        $tail = $carryOverlap && $this->settings->overlapTokens > 0 ? $this->tail($content, $this->settings->overlapTokens) : '';

        $this->reset();

        if ($tail !== '' && $last instanceof PackedBlock) {
            $this->parts = [['text' => $tail, 'overlap' => true]];
            $this->partBlocks = [$last];
        }
    }

    private function reset(): void
    {
        $this->parts = [];
        $this->partBlocks = [];
        $this->roles = [];
        $this->substantive = false;
        $this->chunkPath = $this->titles();
    }

    private function table(PackedBlock $block): void
    {
        $this->flush(false);
        $path = $this->titles();
        $budget = $this->maxBudget($path);

        if ($this->tokens->estimate($block->text) <= $budget) {
            $this->emit($block->text, [$block], ChunkKind::Table, $path);

            return;
        }

        foreach ($this->tableParts($block->text, $budget) as $part) {
            $this->emit($part, [$block], ChunkKind::Table, $path);
        }
    }

    /**
     * Split a table by rows, repeating its header row in every part and
     * never splitting a row. Reads Markdown pipe tables and HTML tables.
     *
     * @return list<string>
     */
    private function tableParts(string $table, int $budget): array
    {
        if (preg_match_all('/<tr\b.*?<\/tr>/is', $table, $matches) > 1) {
            $rows = $matches[0];
            $header = array_shift($rows);

            return $this->groupRows($rows, fn (array $group): string => '<table>'.$header.implode('', $group).'</table>', $budget);
        }

        $lines = array_values(array_filter(explode("\n", $table), fn (string $line): bool => trim($line) !== ''));

        if (count($lines) < 2) {
            return $this->sentences($table, $budget);
        }

        $header = [array_shift($lines)];

        if (preg_match('/^\s*\|?\s*:?-{2,}/', $lines[0]) === 1) {
            $header[] = array_shift($lines);
        }

        return $this->groupRows($lines, fn (array $group): string => implode("\n", [...$header, ...$group]), $budget);
    }

    /**
     * @param  list<string>  $rows
     * @param  callable(list<string>): string  $render
     * @return list<string>
     */
    private function groupRows(array $rows, callable $render, int $budget): array
    {
        $parts = [];
        $group = [];

        foreach ($rows as $row) {
            if ($group !== [] && $this->tokens->estimate($render([...$group, $row])) > $budget) {
                $parts[] = $render($group);
                $group = [];
            }

            $group[] = $row;
        }

        if ($group !== []) {
            $parts[] = $render($group);
        }

        return $parts;
    }

    private function figure(PackedBlock $block, ?PackedBlock $caption): void
    {
        $this->flush(false);
        $path = $this->titles();
        $text = $caption === null || $caption->text === '' ? $block->text : $block->text."\n\n".$caption->text;
        $blocks = $caption === null ? [$block] : [$block, $caption];
        $budget = $this->maxBudget($path);

        foreach ($this->tokens->estimate($text) <= $budget ? [$text] : $this->sentences($text, $budget) as $piece) {
            $this->emit($piece, $blocks, ChunkKind::Figure, $path);
        }
    }

    /**
     * @param  list<PackedBlock>  $blocks
     * @param  list<string>  $path
     */
    private function emit(string $content, array $blocks, ChunkKind $kind, array $path): void
    {
        $content = trim($content);

        if ($content === '' || $blocks === []) {
            return;
        }

        $context = $this->context($path);
        $tokens = $this->tokens->estimate($context === '' ? $content : $context."\n\n".$content);

        if ($tokens > $this->settings->maxTokens) {
            $pieces = $this->sentences($content, $this->maxBudget($path));

            if (count($pieces) > 1) {
                foreach ($pieces as $piece) {
                    $this->emit($piece, $blocks, $kind, $path);
                }

                return;
            }
        }

        $pages = array_map(fn (PackedBlock $block): int => $block->page, $blocks);
        $refs = [];

        foreach ($blocks as $block) {
            if ($block->ref !== null && ! isset($refs[$block->ref])) {
                $refs[$block->ref] = ['ref' => $block->ref, 'page' => $block->page, 'box' => $block->box];
            }
        }

        $this->chunks[] = new ChunkData($content, $context, $tokens, min($pages), max($pages), $path, $kind, array_values($refs));
    }

    /**
     * Pieces of at most `$budget` tokens, cut at sentence ends and line
     * breaks, then at words, then (for a run without spaces) at characters.
     *
     * @return list<string>
     */
    private function sentences(string $text, int $budget): array
    {
        $units = preg_split('/(?<=[.!?])\s+|(?<=\n)/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
        $small = [];

        foreach ($units as $unit) {
            if ($this->tokens->estimate($unit) <= $budget) {
                $small[] = $unit;

                continue;
            }

            foreach (preg_split('/\s+/u', trim($unit), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                array_push($small, ...($this->tokens->estimate($word) <= $budget ? [$word.' '] : mb_str_split($word, max(1, $budget * 4 - 4))));
            }
        }

        $pieces = [];
        $current = '';

        foreach ($small as $unit) {
            $candidate = $current === '' || str_ends_with($current, "\n") || str_ends_with($current, ' ') ? $current.$unit : $current.' '.$unit;

            if ($current !== '' && $this->tokens->estimate(trim($candidate)) > $budget) {
                $pieces[] = trim($current);
                $current = $unit;

                continue;
            }

            $current = $candidate;
        }

        if (trim($current) !== '') {
            $pieces[] = trim($current);
        }

        return array_values(array_filter($pieces, fn (string $piece): bool => $piece !== ''));
    }

    /**
     * The last `$tokens` worth of a chunk, starting at a word.
     */
    private function tail(string $content, int $tokens): string
    {
        $chars = $tokens * 4;

        if (mb_strlen($content) <= $chars) {
            return '';
        }

        $tail = mb_substr($content, -$chars);
        $space = mb_strpos($tail, ' ');

        return trim($space === false ? $tail : mb_substr($tail, $space + 1));
    }

    /**
     * @return list<string>
     */
    private function titles(): array
    {
        return array_column($this->path, 'title');
    }

    /**
     * `"{title} › {section path}"`, deterministic (D-015, B-08).
     *
     * @param  list<string>  $path
     */
    private function context(array $path): string
    {
        return implode(' › ', array_values(array_filter([$this->title, ...$path], fn (string $part): bool => $part !== '')));
    }

    /**
     * The content tokens a packed text chunk aims for under this path.
     *
     * @param  list<string>  $path
     */
    private function budget(array $path): int
    {
        return max(1, min($this->settings->targetTokens, $this->maxBudget($path)));
    }

    /**
     * The most content tokens a chunk under this path may hold.
     *
     * @param  list<string>  $path
     */
    private function maxBudget(array $path): int
    {
        $context = $this->context($path);

        return max(1, $this->settings->maxTokens - ($context === '' ? 0 : $this->tokens->estimate($context."\n\n")));
    }
}
