<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Services\RunScorer;

/**
 * List a set's runs with their metrics (AC 75).
 */
final class ListEvalRunsCommand extends Command
{
    protected $signature = 'almanac:eval:runs {set}';

    protected $description = 'List the runs of an Almanac eval set';

    public function handle(RunScorer $scorer): int
    {
        $set = EvalSetModel::query()->where('slug', (string) $this->argument('set'))->first();

        if ($set === null) {
            $this->components->error('No such eval set.');

            return self::FAILURE;
        }

        $names = $scorer->metricNames($set);

        $this->table(['Run', 'Target', 'When', ...$names], $set->runs()->latest('id')->get()->map(fn (EvalRunModel $run): array => [
            $run->uuid,
            $run->target,
            $run->created_at->toDateTimeString(),
            ...array_map(fn (string $name): string => number_format($run->metric($name) ?? 0.0, 4), $names),
        ])->all());

        return self::SUCCESS;
    }
}
