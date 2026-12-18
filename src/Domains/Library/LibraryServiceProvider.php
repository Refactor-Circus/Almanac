<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library;

use RefactorCircus\Almanac\Domains\Library\Contracts\PublicationRule;
use RefactorCircus\Almanac\Domains\Library\Services\ConfiguredPublicationRule;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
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
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
