<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains;

use Illuminate\Support\ServiceProvider;

/**
 * Registers every domain module's service provider.
 */
class DomainServiceProvider extends ServiceProvider
{
    /**
     * @var list<class-string<ServiceProvider>>
     */
    private const array PROVIDERS = [];

    public function register(): void
    {
        foreach (self::PROVIDERS as $provider) {
            $this->app->register($provider);
        }
    }
}
