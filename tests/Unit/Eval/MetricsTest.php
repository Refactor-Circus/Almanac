<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Eval\Support\Metrics;
use RefactorCircus\Almanac\Domains\Eval\Support\PairedRandomisation;

const JUDGMENTS = ['a' => 3, 'b' => 2, 'c' => 0, 'd' => 1];
const RANKING = ['c', 'a', 'd', 'x'];

it('computes graded nDCG against the ideal ranking of every judgment', function (): void {
    // DCG = 0 + 7/log2(3) + 1/log2(4); IDCG = 7 + 3/log2(3) + 1/log2(4).
    expect(Metrics::ndcg(RANKING, JUDGMENTS, 3))->toEqualWithDelta(0.5234343216, 1e-9)
        ->and(Metrics::ndcg(['a', 'b', 'd'], JUDGMENTS, 3))->toEqualWithDelta(1.0, 1e-12)
        ->and(Metrics::ndcg(RANKING, ['c' => 0], 3))->toBe(0.0);
});

it('computes recall, MRR, hit and judged at k', function (): void {
    expect(Metrics::recall(RANKING, JUDGMENTS, 3))->toEqualWithDelta(2 / 3, 1e-12)
        ->and(Metrics::recall(RANKING, JUDGMENTS, 3, 2))->toEqualWithDelta(1 / 2, 1e-12)
        ->and(Metrics::mrr(RANKING, JUDGMENTS, 3))->toBe(0.5)
        ->and(Metrics::mrr(RANKING, JUDGMENTS, 1))->toBe(0.0)
        ->and(Metrics::hit(RANKING, JUDGMENTS, 2))->toBe(1.0)
        ->and(Metrics::hit(RANKING, JUDGMENTS, 1))->toBe(0.0)
        ->and(Metrics::judged(RANKING, JUDGMENTS, 4))->toBe(0.75)
        ->and(Metrics::judged([], JUDGMENTS, 4))->toBe(0.0);
});

it('reads metrics by name and refuses unknown ones', function (): void {
    expect(Metrics::value('mrr@10', RANKING, JUDGMENTS))->toBe(0.5)
        ->and(fn () => Metrics::value('map@10', RANKING, JUDGMENTS))->toThrow(InvalidArgumentException::class);
});

it('takes nearest-rank percentiles', function (): void {
    expect(Metrics::percentile([5, 1, 3, 2, 4], 50))->toBe(3.0)
        ->and(Metrics::percentile([5, 1, 3, 2, 4], 95))->toBe(5.0)
        ->and(Metrics::percentile([], 95))->toBe(0.0);
});

it('gives a seeded, repeatable p-value that separates a real difference from noise', function (): void {
    $a = array_fill(0, 30, 0.4);
    $better = array_map(fn (int $i): float => 0.6 + ($i % 3) * 0.01, range(0, 29));
    $noise = array_map(fn (int $i): float => $i % 2 === 0 ? 0.41 : 0.39, range(0, 29));

    expect(PairedRandomisation::pValue($a, $better, 2000, 7))->toBeLessThan(0.01)
        ->and(PairedRandomisation::pValue($a, $noise, 2000, 7))->toBeGreaterThan(0.5)
        ->and(PairedRandomisation::pValue($a, $noise, 2000, 7))->toBe(PairedRandomisation::pValue($a, $noise, 2000, 7));
});
