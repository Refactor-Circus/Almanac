<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Services;

use RefactorCircus\Almanac\Domains\Eval\Enums\JudgmentSource;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Support\Metrics;

/**
 * Scores a set's rankings (AC 70): every metric per query, the mean overall
 * and per `kind`, and latency p50/p95. `model` judgments are left out unless
 * `eval.gate_on_model_judgments` is on, because runs back the alias gate.
 */
final class RunScorer
{
    /**
     * The metrics every run reports, the set's primary metric first.
     *
     * @return list<string>
     */
    public function metricNames(EvalSetModel $set): array
    {
        $window = config('almanac.search.rank_window');
        $recall = 'recall@'.(is_numeric($window) ? (int) $window : 50);

        return array_values(array_unique([$set->primary_metric, 'ndcg@10', $recall, 'mrr@10', 'hit@10', 'judged@10']));
    }

    /**
     * @param  array<string, array{ranking: list<string>, scores?: list<float>, ms?: float|int}>  $results  Query key => its ranking.
     * @return array{metrics: array<string, mixed>, queries: array<string, array<string, mixed>>}
     */
    public function score(EvalSetModel $set, array $results): array
    {
        $set->loadMissing('queries.judgments');
        $names = $this->metricNames($set);
        $relevantGrade = is_numeric(config('almanac.eval.relevant_grade')) ? (int) config('almanac.eval.relevant_grade') : 1;
        $queries = [];
        $byKind = [];
        $latencies = [];

        foreach ($set->queries as $query) {
            $ranking = $results[$query->key]['ranking'] ?? [];
            $judgments = $this->judgments($query);
            $values = [];

            foreach ($names as $name) {
                $values[$name] = round(Metrics::value($name, $ranking, $judgments, $relevantGrade), 6);
            }

            $ms = $results[$query->key]['ms'] ?? null;

            if ($ms !== null) {
                $latencies[] = (float) $ms;
            }

            $queries[$query->key] = [
                'kind' => $query->kind,
                'retrieved' => array_slice($ranking, 0, 100),
                'scores' => array_slice($results[$query->key]['scores'] ?? [], 0, 100),
                'metrics' => $values,
                'ms' => $ms,
            ];
            $byKind[$query->kind ?? 'default'][] = $values;
        }

        $overall = $this->mean(array_column($queries, 'metrics'), $names);
        $overall['latency_p50_ms'] = round(Metrics::percentile($latencies, 50), 1);
        $overall['latency_p95_ms'] = round(Metrics::percentile($latencies, 95), 1);
        $overall['queries'] = count($queries);

        return [
            'metrics' => [
                'overall' => $overall,
                'by_kind' => array_map(fn (array $rows): array => $this->mean($rows, $names) + ['queries' => count($rows)], $byKind),
            ],
            'queries' => $queries,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function judgments(EvalQueryModel $query): array
    {
        $includeModel = config('almanac.eval.gate_on_model_judgments') === true;
        $judgments = [];

        foreach ($query->judgments as $judgment) {
            /** @var EvalJudgmentModel $judgment */
            if ($includeModel || $judgment->source !== JudgmentSource::Model) {
                $judgments[$judgment->target] = $judgment->grade;
            }
        }

        return $judgments;
    }

    /**
     * @param  list<array<string, float>>  $rows
     * @param  list<string>  $names
     * @return array<string, float>
     */
    private function mean(array $rows, array $names): array
    {
        $mean = [];

        foreach ($names as $name) {
            $values = array_column($rows, $name);
            $mean[$name] = $values === [] ? 0.0 : round(array_sum($values) / count($values), 6);
        }

        return $mean;
    }
}
