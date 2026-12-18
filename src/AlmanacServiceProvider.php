<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac;

use Illuminate\Support\ServiceProvider;
use RefactorCircus\Almanac\Console\Commands\AlmanacCommand;

class AlmanacServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/almanac.php', 'almanac');

        $this->app->singleton(Almanac::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/almanac.php' => config_path('almanac.php'),
        ], ['almanac', 'almanac-config']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['almanac', 'almanac-migrations']);

        $this->commands([
            AlmanacCommand::class,
        ]);
    }
}
