<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Support;

use InvalidArgumentException;

/**
 * Standard IR metrics as pure functions (AC 70). A ranking is the list of
 * retrieved targets, best first; judgments map a target to its grade (0-3).
 * Unjudged targets count as not relevant.
 */
final class Metrics
{
    /**
     * Graded nDCG@k: gain `2^grade - 1`, discount `log2(rank + 1)`, the ideal
     * ranking from every judgment of the query (Järvelin and Kekäläinen).
     *
     * @param  list<string>  $ranking
     * @param  array<string, int>  $judgments
     */
    public static function ndcg(array $ranking, array $judgments, int $k): float
    {
        $ideal = array_values($judgments);
        rsort($ideal);
        $idcg = self::dcg(array_slice($ideal, 0, $k));

        if ($idcg <= 0.0) {
            return 0.0;
        }

        $grades = array_map(fn (string $target): int => $judgments[$target] ?? 0, array_slice($ranking, 0, $k));

        return self::dcg($grades) / $idcg;
    }

    /**
     * The share of the query's relevant targets found in the top k.
     *
     * @param  list<string>  $ranking
     * @param  array<string, int>  $judgments
     */
    public static function recall(array $ranking, array $judgments, int $k, int $relevantGrade = 1): float
    {
        $relevant = self::relevant($judgments, $relevantGrade);

        if ($relevant === []) {
            return 0.0;
        }

        return count(array_intersect(array_slice($ranking, 0, $k), $relevant)) / count($relevant);
    }

    /**
     * The reciprocal rank of the first relevant target in the top k; 0 when none.
     *
     * @param  list<string>  $ranking
     * @param  array<string, int>  $judgments
     */
    public static function mrr(array $ranking, array $judgments, int $k, int $relevantGrade = 1): float
    {
        foreach (array_slice($ranking, 0, $k) as $index => $target) {
            if (($judgments[$target] ?? 0) >= $relevantGrade) {
                return 1 / ($index + 1);
            }
        }

        return 0.0;
    }

    /**
     * 1 when a relevant target is in the top k, else 0 (its mean is the hit rate).
     *
     * @param  list<string>  $ranking
     * @param  array<string, int>  $judgments
     */
    public static function hit(array $ranking, array $judgments, int $k, int $relevantGrade = 1): float
    {
        return self::mrr($ranking, $judgments, $k, $relevantGrade) > 0.0 ? 1.0 : 0.0;
    }

    /**
     * The share of the top k that has a judgment.
     *
     * @param  list<string>  $ranking
     * @param  array<string, int>  $judgments
     */
    public static function judged(array $ranking, array $judgments, int $k): float
    {
        $top = array_slice($ranking, 0, $k);

        if ($top === []) {
            return 0.0;
        }

        return count(array_filter($top, fn (string $target): bool => array_key_exists($target, $judgments))) / count($top);
    }

    /**
     * The p-th percentile (nearest rank) of a list of values.
     *
     * @param  list<float|int>  $values
     */
    public static function percentile(array $values, float $p): float
    {
        if ($values === []) {
            return 0.0;
        }

        sort($values);
        $rank = (int) ceil($p / 100 * count($values));

        return (float) $values[max(0, min(count($values) - 1, $rank - 1))];
    }

    /**
     * A metric by name (`ndcg@10`, `recall@50`, `mrr@10`, `hit@10`, `judged@10`).
     *
     * @param  list<string>  $ranking
     * @param  array<string, int>  $judgments
     */
    public static function value(string $name, array $ranking, array $judgments, int $relevantGrade = 1): float
    {
        [$metric, $k] = self::parse($name);

        return match ($metric) {
            'ndcg' => self::ndcg($ranking, $judgments, $k),
            'recall' => self::recall($ranking, $judgments, $k, $relevantGrade),
            'mrr' => self::mrr($ranking, $judgments, $k, $relevantGrade),
            'hit' => self::hit($ranking, $judgments, $k, $relevantGrade),
            'judged' => self::judged($ranking, $judgments, $k),
            default => throw new InvalidArgumentException("Unknown metric [{$name}]."),
        };
    }

    /**
     * @return array{0: string, 1: int}
     */
    public static function parse(string $name): array
    {
        if (preg_match('/^(ndcg|recall|mrr|hit|judged)@(\d+)$/', $name, $match) !== 1 || (int) $match[2] < 1) {
            throw new InvalidArgumentException("Unknown metric [{$name}].");
        }

        return [$match[1], (int) $match[2]];
    }

    /**
     * @param  list<int>  $grades
     */
    private static function dcg(array $grades): float
    {
        $dcg = 0.0;

        foreach ($grades as $index => $grade) {
            $dcg += (2 ** $grade - 1) / log($index + 2, 2);
        }

        return $dcg;
    }

    /**
     * @param  array<string, int>  $judgments
     * @return list<string>
     */
    private static function relevant(array $judgments, int $relevantGrade): array
    {
        return array_map(strval(...), array_keys(array_filter($judgments, fn (int $grade): bool => $grade >= $relevantGrade)));
    }
}
