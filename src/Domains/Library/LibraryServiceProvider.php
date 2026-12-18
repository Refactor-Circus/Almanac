<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library;

use RefactorCircus\Almanac\Domains\Library\Console\Commands\ExportMarkdownCommand;
use RefactorCircus\Almanac\Domains\Library\Contracts\PublicationRule;
use RefactorCircus\Almanac\Domains\Library\Flows\IndexDirectoriesFlow;
use RefactorCircus\Almanac\Domains\Library\Services\ConfiguredPublicationRule;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Impex\Domains\Flow\Services\FlowRegistry;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Collections, owner types and taxonomies from config, and the publication
 * rule a host may replace.
 */
final class LibraryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Library::class);
        $this->app->bindIf(PublicationRule::class, ConfiguredPublicationRule::class);

        $this->app->afterResolving(FlowRegistry::class, function (FlowRegistry $flows): void {
            if (! $flows->has(IndexDirectoriesFlow::SLUG)) {
                $flows->register(IndexDirectoriesFlow::SLUG, IndexDirectoriesFlow::class);
            }
        });
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([ExportMarkdownCommand::class]);
        }
    }
}
