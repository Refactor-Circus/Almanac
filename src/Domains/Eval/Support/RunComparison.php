<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Support;

use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;

/**
 * Two runs of a set compared on one metric (AC 72): per-query deltas, the
 * improved and regressed counts, and a seeded paired randomisation p-value,
 * reported and never gated on.
 */
final readonly class RunComparison
{
    /**
     * @param  array<string, array{before: float, after: float, delta: float}>  $queries
     */
    public function __construct(
        public string $metric,
        public float $before,
        public float $after,
        public array $queries,
        public int $improved,
        public int $regressed,
        public float $pValue,
        public bool $underpowered,
    ) {}

    public static function of(EvalRunModel $before, EvalRunModel $after, string $metric, int $seed = 42): self
    {
        $queries = [];

        foreach ($after->queries as $key => $query) {
            $now = $query['metrics'][$metric] ?? null;
            $then = $before->queries[$key]['metrics'][$metric] ?? null;

            if (is_numeric($now) && is_numeric($then)) {
                $queries[(string) $key] = ['before' => (float) $then, 'after' => (float) $now, 'delta' => round((float) $now - (float) $then, 6)];
            }
        }

        $deltas = array_column($queries, 'delta');

        return new self(
            $metric,
            $before->metric($metric) ?? 0.0,
            $after->metric($metric) ?? 0.0,
            $queries,
            count(array_filter($deltas, fn (float $delta): bool => $delta > 1e-9)),
            count(array_filter($deltas, fn (float $delta): bool => $delta < -1e-9)),
            PairedRandomisation::pValue(array_column($queries, 'before'), array_column($queries, 'after'), 10000, $seed),
            count($queries) < 30,
        );
    }
}
