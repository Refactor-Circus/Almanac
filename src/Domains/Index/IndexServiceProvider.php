<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index;

use RefactorCircus\Almanac\Domains\Index\Console\Commands\ApiKeyRoleCommand;
use RefactorCircus\Almanac\Domains\Index\Console\Commands\CompareGenerationsCommand;
use RefactorCircus\Almanac\Domains\Index\Console\Commands\CreateGenerationCommand;
use RefactorCircus\Almanac\Domains\Index\Console\Commands\DoctorCommand;
use RefactorCircus\Almanac\Domains\Index\Console\Commands\PointAliasCommand;
use RefactorCircus\Almanac\Domains\Index\Console\Commands\PutSynonymsCommand;
use RefactorCircus\Almanac\Domains\Index\Console\Commands\RetireGenerationCommand;
use RefactorCircus\Almanac\Domains\Index\Contracts\PointGate;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Services\OpenPointGate;
use RefactorCircus\Almanac\Domains\Index\Services\StretchSearchClient;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Generations, the mapping, the writer and the one way to Elasticsearch.
 */
final class IndexServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singletonIf(SearchClient::class, StretchSearchClient::class);
        $this->app->bindIf(PointGate::class, OpenPointGate::class);
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([
                CreateGenerationCommand::class,
                PointAliasCommand::class,
                RetireGenerationCommand::class,
                CompareGenerationsCommand::class,
                PutSynonymsCommand::class,
                ApiKeyRoleCommand::class,
                DoctorCommand::class,
            ]);
        }
    }
}
