<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Support;

use InvalidArgumentException;

/**
 * The TREC files `trec_eval` and `ir_measures` read (AC 69): topics
 * (`id<TAB>query`), qrels (`query_id 0 target grade`) and runs
 * (`query_id Q0 target rank score tag`). A malformed line throws an
 * InvalidArgumentException naming its line; the import actions turn it
 * into a validation error.
 */
final class TrecFormat
{
    /**
     * @return array<string, string> Query id => query.
     */
    public static function topics(string $contents): array
    {
        $topics = [];

        foreach (self::lines($contents) as $number => $line) {
            $parts = explode("\t", $line, 2);

            if (count($parts) !== 2 || trim($parts[1]) === '') {
                throw new InvalidArgumentException("Line {$number} is not `id<TAB>query`.");
            }

            $topics[trim($parts[0])] = trim($parts[1]);
        }

        return $topics;
    }

    /**
     * @return array<string, array<string, int>> Query id => target => grade.
     */
    public static function qrels(string $contents): array
    {
        $qrels = [];

        foreach (self::lines($contents) as $number => $line) {
            $parts = preg_split('/\s+/', $line) ?: [];

            if (count($parts) !== 4 || ! is_numeric($parts[3])) {
                throw new InvalidArgumentException("Line {$number} is not `query_id 0 target grade`.");
            }

            $qrels[$parts[0]][$parts[2]] = max(0, min(3, (int) $parts[3]));
        }

        return $qrels;
    }

    /**
     * @return array<string, list<array{target: string, score: float}>> Query id => results by rank.
     */
    public static function run(string $contents): array
    {
        $rows = [];

        foreach (self::lines($contents) as $number => $line) {
            $parts = preg_split('/\s+/', $line) ?: [];

            if (count($parts) < 5 || ! is_numeric($parts[3]) || ! is_numeric($parts[4])) {
                throw new InvalidArgumentException("Line {$number} is not `query_id Q0 target rank score tag`.");
            }

            $rows[$parts[0]][] = ['target' => $parts[2], 'rank' => (int) $parts[3], 'score' => (float) $parts[4]];
        }

        $run = [];

        foreach ($rows as $query => $results) {
            usort($results, fn (array $a, array $b): int => [$a['rank'], -$a['score']] <=> [$b['rank'], -$b['score']]);
            $run[(string) $query] = array_map(fn (array $row): array => ['target' => $row['target'], 'score' => $row['score']], $results);
        }

        return $run;
    }

    /**
     * @param  array<string, list<array{target: string, score: float}>>  $run
     */
    public static function writeRun(array $run, string $tag): string
    {
        $tag = preg_replace('/\s+/', '_', $tag) ?: 'almanac';
        $lines = [];

        foreach ($run as $query => $results) {
            foreach ($results as $index => $result) {
                $lines[] = sprintf('%s Q0 %s %d %s %s', $query, $result['target'], $index + 1, rtrim(rtrim(number_format($result['score'], 6, '.', ''), '0'), '.') ?: '0', $tag);
            }
        }

        return implode("\n", $lines).($lines === [] ? '' : "\n");
    }

    /**
     * Non-blank, non-comment lines by 1-based line number.
     *
     * @return array<int, string>
     */
    private static function lines(string $contents): array
    {
        $lines = [];

        foreach (preg_split('/\R/', $contents) ?: [] as $index => $line) {
            $line = trim($line);

            if ($line !== '' && ! str_starts_with($line, '#')) {
                $lines[$index + 1] = $line;
            }
        }

        return $lines;
    }
}
