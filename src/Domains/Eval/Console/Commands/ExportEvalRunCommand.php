<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Almanac\Domains\Eval\Actions\ExportEvalRunAction;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;

/**
 * Write a run as a TREC run file (AC 69), to stdout or a path.
 */
final class ExportEvalRunCommand extends Command
{
    protected $signature = 'almanac:eval:export-run {run : The run uuid} {--output= : A file to write}';

    protected $description = 'Export an Almanac eval run as a TREC run file';

    public function handle(ExportEvalRunAction $export): int
    {
        $run = EvalRunModel::query()->where('uuid', (string) $this->argument('run'))->first();

        if ($run === null) {
            $this->components->error('No such run.');

            return self::FAILURE;
        }

        $file = $export->execute($run);
        $output = $this->option('output');

        if (is_string($output) && $output !== '') {
            file_put_contents($output, $file);
            $this->components->info("Wrote [{$output}].");
        } else {
            $this->output->write($file);
        }

        return self::SUCCESS;
    }
}
