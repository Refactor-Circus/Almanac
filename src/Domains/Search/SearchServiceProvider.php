<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search;

use Illuminate\Contracts\Foundation\Application;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Domains\Search\Contracts\PrincipalResolver;
use RefactorCircus\Almanac\Domains\Search\Services\AbilityAccessScope;
use RefactorCircus\Almanac\Domains\Search\Services\DefaultPrincipalResolver;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;
use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * Document search, passage retrieval and reading, and the access scope every
 * path goes through.
 */
final class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AccessScope::class, fn (Application $app): AccessScope => $this->configured($app, 'almanac.access.scope', AccessScope::class, AbilityAccessScope::class));
        $this->app->bind(PrincipalResolver::class, fn (Application $app): PrincipalResolver => $this->configured($app, 'almanac.access.principal_resolver', PrincipalResolver::class, DefaultPrincipalResolver::class));
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $contract
     * @param  class-string<T>  $default
     * @return T
     */
    private function configured(Application $app, string $key, string $contract, string $default): object
    {
        $class = $app->make('config')->get($key) ?? $default;
        $instance = is_string($class) ? $app->make($class) : null;

        if (! $instance instanceof $contract) {
            throw ConfigurationException::forEntry($key, 'name a class implementing '.class_basename($contract));
        }

        return $instance;
    }
}
