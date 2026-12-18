<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest;

use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Sources, flows, fetching, parsing through Tarmac and chunking.
 */
final class IngestServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
