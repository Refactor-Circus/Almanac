<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

/**
 * Turns index hits into passages (AC 52): the body cut from the passage at
 * `body_offset`, cleaned of control and zero-width characters (AC 59),
 * truncated at a word boundary, with its pages, blocks, citation and the
 * highlight fragments that fall inside the body.
 */
final class Citations
{
    /**
     * The `_source` fields a passage needs.
     */
    public const array CHUNK_FIELDS = ['chunk', 'document', 'slug', 'collection', 'title', 'version', 'file_url', 'passage', 'body_offset', 'section', 'kind', 'ordinal', 'page_start', 'page_end', 'token_count', 'blocks'];

    /**
     * A passage from a chunk's `_source`; `$document` supplies what the
     * chunk source left out (a collapsed hit's inner hit carries only chunk
     * fields).
     *
     * @param  array<string, mixed>  $chunk
     * @param  array<string, mixed>  $document
     * @param  list<string>|null  $highlights
     */
    public static function passage(array $chunk, array $document = [], ?float $score = null, ?array $highlights = null): Passage
    {
        $source = [...$document, ...$chunk];
        $body = self::body($source);
        [$text, $truncated] = self::truncate($body, SearchSettings::maxPassageChars());
        $key = self::string($source, 'chunk');

        return new Passage(
            chunk: $key,
            documentId: self::string($source, 'document'),
            document: self::string($source, 'slug'),
            collection: self::string($source, 'collection'),
            title: self::string($source, 'title'),
            version: self::string($source, 'version'),
            text: $text,
            truncated: $truncated,
            section: self::section($source),
            kind: self::string($source, 'kind') ?: 'text',
            pageStart: self::int($source, 'page_start'),
            pageEnd: max(self::int($source, 'page_start'), self::int($source, 'page_end')),
            fileUrl: ($url = self::string($source, 'file_url')) === '' ? null : $url,
            blocks: self::blocks($source),
            ordinal: self::int($source, 'ordinal'),
            tokens: self::int($source, 'token_count'),
            score: $score,
            highlights: $highlights === null ? null : self::inBody($highlights, $body),
            chunks: [$key],
        );
    }

    /**
     * Passages of consecutive chunks of one section joined into one, the
     * text de-overlapped and capped at `max_passage_chars` per chunk.
     *
     * @param  list<array<string, mixed>>  $chunks  In reading order.
     * @param  array<string, mixed>  $matched  The chunk that ranked.
     * @param  list<string>|null  $highlights
     */
    public static function merged(array $chunks, array $matched, ?float $score = null, ?array $highlights = null): Passage
    {
        $passage = self::passage($matched, [], $score, $highlights);

        if (count($chunks) < 2) {
            return $passage;
        }

        $text = '';
        $blocks = [];
        $tokens = 0;

        foreach ($chunks as $chunk) {
            $text = self::join($text, self::body($chunk));
            array_push($blocks, ...self::blocks($chunk));
            $tokens += self::int($chunk, 'token_count');
        }

        [$text, $truncated] = self::truncate($text, SearchSettings::maxPassageChars() * count($chunks));

        return new Passage(
            chunk: $passage->chunk,
            documentId: $passage->documentId,
            document: $passage->document,
            collection: $passage->collection,
            title: $passage->title,
            version: $passage->version,
            text: $text,
            truncated: $truncated,
            section: $passage->section,
            kind: $passage->kind,
            pageStart: min(array_map(fn (array $chunk): int => self::int($chunk, 'page_start'), $chunks)),
            pageEnd: max(array_map(fn (array $chunk): int => max(self::int($chunk, 'page_start'), self::int($chunk, 'page_end')), $chunks)),
            fileUrl: $passage->fileUrl,
            blocks: $blocks,
            ordinal: $passage->ordinal,
            tokens: $tokens,
            score: $score,
            highlights: $passage->highlights,
            chunks: array_map(fn (array $chunk): string => self::string($chunk, 'chunk'), $chunks),
        );
    }

    /**
     * The chunk body: the passage after its context prefix, cleaned.
     *
     * @param  array<string, mixed>  $source
     */
    public static function body(array $source): string
    {
        $passage = self::string($source, 'passage');

        return self::clean(mb_substr($passage, max(0, self::int($source, 'body_offset'))));
    }

    /**
     * Strip control characters (but newlines and tabs) and zero-width and
     * bidirectional formatting characters: retrieved text is data, and a
     * hidden instruction in it must not survive (AC 59).
     */
    public static function clean(string $text): string
    {
        return (string) preg_replace('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}-\x{009F}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2064}\x{2066}-\x{2069}\x{FEFF}]/u', '', $text);
    }

    /**
     * Cut at the last word boundary within `$limit` characters.
     *
     * @return array{0: string, 1: bool}
     */
    public static function truncate(string $text, int $limit): array
    {
        if (mb_strlen($text) <= $limit) {
            return [$text, false];
        }

        $cut = mb_substr($text, 0, $limit);
        $boundary = max((int) mb_strrpos($cut, ' '), (int) mb_strrpos($cut, "\n"));

        return [rtrim($boundary > 0 ? mb_substr($cut, 0, $boundary) : $cut), true];
    }

    /**
     * Join two consecutive chunk bodies, dropping the overlap the chunker
     * repeats at the start of the second: the longest end of the first (8
     * characters at least) that the second starts with.
     */
    public static function join(string $first, string $second): string
    {
        if ($first === '') {
            return $second;
        }

        $length = mb_strlen($first);
        $start = max(0, $length - mb_strlen($second));
        $probe = mb_substr($second, 0, 8);
        $offset = mb_strlen($probe) < 8 ? false : mb_strpos($first, $probe, $start);

        while ($offset !== false) {
            $tail = mb_substr($first, $offset);

            if (str_starts_with($second, $tail)) {
                return $first.mb_substr($second, mb_strlen($tail));
            }

            $offset = mb_strpos($first, $probe, $offset + 1);
        }

        return $first."\n\n".$second;
    }

    /**
     * The section path a hit stores joined with ` › `.
     *
     * @param  array<string, mixed>  $source
     * @return list<string>
     */
    public static function section(array $source): array
    {
        $section = self::string($source, 'section');

        return $section === '' ? [] : array_values(array_filter(array_map(trim(...), explode('›', $section)), fn (string $part): bool => $part !== ''));
    }

    /**
     * @param  array<string, mixed>  $source
     */
    public static function string(array $source, string $key): string
    {
        $value = $source[$key] ?? null;

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param  array<string, mixed>  $source
     */
    public static function int(array $source, string $key): int
    {
        $value = $source[$key] ?? null;

        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * The highlight fragments of a hit on `passage`.
     *
     * @param  array<string, mixed>  $hit
     * @return list<string>
     */
    public static function highlights(array $hit): array
    {
        $fragments = $hit['highlight']['passage'] ?? [];

        return array_values(array_filter(is_array($fragments) ? $fragments : [], is_string(...)));
    }

    /**
     * @param  array<string, mixed>  $source
     * @return list<array{ref: string, page: int, box: array<string, float>|null}>
     */
    private static function blocks(array $source): array
    {
        $blocks = [];

        foreach (is_array($source['blocks'] ?? null) ? $source['blocks'] : [] as $block) {
            if (! is_array($block)) {
                continue;
            }

            $box = null;

            if (is_array($block['box'] ?? null)) {
                $box = [];

                foreach (['left', 'top', 'width', 'height'] as $side) {
                    $box[$side] = is_numeric($block['box'][$side] ?? null) ? (float) $block['box'][$side] : 0.0;
                }
            }

            $blocks[] = ['ref' => self::string($block, 'ref'), 'page' => self::int($block, 'page'), 'box' => $box];
        }

        return $blocks;
    }

    /**
     * Keep the fragments that come from the body, not the context prefix
     * (AC 57).
     *
     * @param  list<string>  $fragments
     * @return list<string>
     */
    private static function inBody(array $fragments, string $body): array
    {
        return array_values(array_filter(
            array_map(self::clean(...), $fragments),
            fn (string $fragment): bool => str_contains($body, trim(strip_tags($fragment))),
        ));
    }
}
