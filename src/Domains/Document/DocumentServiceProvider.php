<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document;

use RefactorCircus\Almanac\Domains\Document\Services\OwnerResolvers;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Documents, their owners, terms, versions and chunks.
 */
final class DocumentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OwnerResolvers::class);
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
