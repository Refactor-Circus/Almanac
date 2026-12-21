<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Support;

/**
 * Front matter of a Markdown file (AC 67): a `---` block at the top, read
 * as the YAML subset these files need: `key: value`, inline lists
 * `key: [a, b]`, block lists (`- a`) and one level of nested maps
 * (`owners:` then `  manufacturer: [Acme]`). Anything else is ignored.
 */
final readonly class FrontMatter
{
    /**
     * @param  array<string, mixed>  $fields
     */
    public function __construct(public array $fields, public string $body) {}

    public static function parse(string $markdown): self
    {
        $markdown = ltrim($markdown, "\u{FEFF}");

        if (preg_match('/\A---\R(.*?)\R---\R?(.*)\z/s', $markdown, $match) !== 1) {
            return new self([], $markdown);
        }

        return new self(self::yaml($match[1]), $match[2]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function yaml(string $block): array
    {
        $fields = [];
        $parent = null;
        $child = null;

        foreach (preg_split('/\R/', $block) ?: [] as $line) {
            if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
                continue;
            }

            $indented = preg_match('/^\s+/', $line) === 1;

            if (preg_match('/^\s*-\s+(.*)$/', $line, $item) === 1) {
                $value = self::scalar($item[1]);

                if ($child !== null && $parent !== null && is_array($fields[$parent])) {
                    $fields[$parent][$child][] = $value;
                } elseif ($parent !== null) {
                    $fields[$parent] = [...(is_array($fields[$parent]) ? $fields[$parent] : []), $value];
                }

                continue;
            }

            if (preg_match('/^\s*([A-Za-z0-9_.-]+)\s*:\s*(.*)$/', $line, $pair) !== 1) {
                continue;
            }

            [$key, $raw] = [$pair[1], trim($pair[2])];

            if ($indented && $parent !== null) {
                $fields[$parent] = is_array($fields[$parent]) ? $fields[$parent] : [];
                $fields[$parent][$key] = $raw === '' ? [] : self::value($raw);
                $child = $raw === '' ? $key : null;

                continue;
            }

            $fields[$key] = $raw === '' ? [] : self::value($raw);
            $parent = $key;
            $child = null;
        }

        return $fields;
    }

    private static function value(string $raw): mixed
    {
        if (preg_match('/^\[(.*)\]$/', $raw, $list) === 1) {
            return trim($list[1]) === '' ? [] : array_map(fn (?string $item): string => self::scalar((string) $item), str_getcsv($list[1], ',', '"', ''));
        }

        return self::scalar($raw);
    }

    private static function scalar(string $raw): string
    {
        $raw = trim($raw);

        if (preg_match('/^([\'"])(.*)\1$/', $raw, $quoted) === 1) {
            return $quoted[2];
        }

        return $raw;
    }
}
