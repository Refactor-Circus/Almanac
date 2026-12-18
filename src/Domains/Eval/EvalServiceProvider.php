<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval;

use Illuminate\Contracts\Foundation\Application;
use RefactorCircus\Almanac\Domains\Eval\Console\Commands\ExportEvalRunCommand;
use RefactorCircus\Almanac\Domains\Eval\Console\Commands\ImportEvalRunCommand;
use RefactorCircus\Almanac\Domains\Eval\Console\Commands\ImportEvalSetCommand;
use RefactorCircus\Almanac\Domains\Eval\Console\Commands\ListEvalRunsCommand;
use RefactorCircus\Almanac\Domains\Eval\Console\Commands\RunEvalCommand;
use RefactorCircus\Almanac\Domains\Eval\Services\EvalPointGate;
use RefactorCircus\Almanac\Domains\Index\Contracts\PointGate;
use RefactorCircus\Almanac\Domains\Index\Services\OpenPointGate;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Eval sets, judgments and runs, and the alias gate they back.
 */
final class EvalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PointGate::class, fn (Application $app): PointGate => $app->make('config')->get('almanac.lifecycle.require_eval') === true
            ? $app->make(EvalPointGate::class)
            : $app->make(OpenPointGate::class));
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ImportEvalSetCommand::class,
                ImportEvalRunCommand::class,
                ExportEvalRunCommand::class,
                ListEvalRunsCommand::class,
                RunEvalCommand::class,
            ]);
        }
    }
}
