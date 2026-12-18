<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Almanac\Domains\Eval\Actions\RunEvalAction;
use RefactorCircus\Almanac\Domains\Eval\Data\RunEvalData;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Services\RunScorer;
use RefactorCircus\Almanac\Domains\Eval\Support\RunComparison;

/**
 * Run an eval set against an index, and compare with another run (AC 71, 72).
 */
final class RunEvalCommand extends Command
{
    protected $signature = 'almanac:eval
        {set : The set slug}
        {--index= : An index or alias (the alias by default)}
        {--mode= : lexical, semantic, hybrid or linear}
        {--rerank= : true or false}
        {--only=* : Run only these query ids}
        {--unscoped : Run without the access filter}
        {--compare= : A run uuid, or an index to run and compare with}';

    protected $description = 'Run an Almanac eval set';

    public function handle(RunEvalAction $runner, RunScorer $scorer): int
    {
        $set = EvalSetModel::query()->where('slug', (string) $this->argument('set'))->first();

        if ($set === null) {
            $this->components->error('No such eval set.');

            return self::FAILURE;
        }

        $rerank = $this->option('rerank');
        $data = RunEvalData::from(array_filter([
            'index' => $this->option('index'),
            'mode' => $this->option('mode'),
            'rerank' => is_string($rerank) ? filter_var($rerank, FILTER_VALIDATE_BOOLEAN) : null,
            'only' => $this->option('only'),
            'unscoped' => (bool) $this->option('unscoped'),
        ], fn (mixed $value): bool => $value !== null));

        $run = $runner->execute($set, $data);
        $names = $scorer->metricNames($set);

        $this->table(['Metric', 'Value'], array_map(fn (string $name): array => [$name, number_format($run->metric($name) ?? 0.0, 4)], [...$names, 'latency_p50_ms', 'latency_p95_ms']));
        $this->components->info("Stored run [{$run->uuid}] on [{$run->target}].");

        $compare = $this->option('compare');

        if (is_string($compare) && $compare !== '') {
            $other = EvalRunModel::query()->where('uuid', $compare)->first()
                ?? $runner->execute($set, new RunEvalData($compare, $data->mode, $data->rerank, $data->only, $data->unscoped));
            $this->compare($other, $run, $set->primary_metric);
        }

        return self::SUCCESS;
    }

    private function compare(EvalRunModel $before, EvalRunModel $after, string $metric): void
    {
        $comparison = RunComparison::of($before, $after, $metric);

        $this->table(['Query', 'Before', 'After', 'Delta'], array_map(
            fn (string $key, array $row): array => [$key, number_format($row['before'], 4), number_format($row['after'], 4), sprintf('%+.4f', $row['delta'])],
            array_keys($comparison->queries),
            $comparison->queries,
        ));

        $this->line(sprintf('%s: %.4f (%s) -> %.4f (%s); %d improved, %d regressed; p = %.4f (paired randomisation, 10,000 permutations).', $metric, $comparison->before, $before->target, $comparison->after, $after->target, $comparison->improved, $comparison->regressed, $comparison->pValue));

        if ($comparison->underpowered) {
            $this->components->warn('Fewer than 30 queries: the comparison has little power.');
        }
    }
}
