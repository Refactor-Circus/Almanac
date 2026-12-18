<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Eval\Actions\ImportEvalRunAction;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;

/**
 * Store a TREC run from another system as a run of the set (AC 69).
 */
final class ImportEvalRunCommand extends Command
{
    protected $signature = 'almanac:eval:import-run {set} {path} {--label=external : A name for the run}';

    protected $description = 'Import a TREC run file as an Almanac eval run';

    public function handle(ImportEvalRunAction $import): int
    {
        $set = EvalSetModel::query()->where('slug', (string) $this->argument('set'))->first();
        $path = (string) $this->argument('path');
        $contents = is_file($path) && is_readable($path) ? file_get_contents($path) : false;

        if ($set === null || $contents === false) {
            $this->components->error($set === null ? 'No such eval set.' : "Cannot read [{$path}].");

            return self::FAILURE;
        }

        try {
            $run = $import->execute($set, $contents, (string) $this->option('label'));
        } catch (ValidationException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Stored run [{$run->uuid}]: {$set->primary_metric} = ".($run->metric($set->primary_metric) ?? 0.0));

        return self::SUCCESS;
    }
}
