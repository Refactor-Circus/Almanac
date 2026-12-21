<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Support;

/**
 * A two-sided paired randomisation (permutation) test on per-query
 * differences (AC 72): each permutation flips the sign of every difference
 * with probability one half. Seeded with a Park-Miller generator, so a seed
 * always gives the same p-value. Reported, never gated on.
 */
final class PairedRandomisation
{
    /**
     * @param  list<float>  $a
     * @param  list<float>  $b  Paired with `$a` by position.
     */
    public static function pValue(array $a, array $b, int $permutations = 10000, int $seed = 42): float
    {
        $count = min(count($a), count($b));

        if ($count === 0) {
            return 1.0;
        }

        $differences = [];

        for ($i = 0; $i < $count; $i++) {
            $differences[] = $b[$i] - $a[$i];
        }

        $observed = abs(array_sum($differences) / $count);
        $state = max(1, abs($seed) % 2147483647);
        $atLeast = 0;

        for ($p = 0; $p < $permutations; $p++) {
            $sum = 0.0;

            foreach ($differences as $difference) {
                $state = self::next($state);
                $sum += (($state >> 16) & 1) === 1 ? -$difference : $difference;
            }

            if (abs($sum / $count) >= $observed - 1e-12) {
                $atLeast++;
            }
        }

        return ($atLeast + 1) / ($permutations + 1);
    }

    /**
     * One step of the Park-Miller minimal standard generator (multiplier
     * 48271, modulus 2^31 - 1), which stays inside 64-bit integers. The
     * caller reads a high bit of the new state as its coin flip.
     */
    private static function next(int $state): int
    {
        return ($state * 48271) % 2147483647;
    }
}
