<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains;

use Illuminate\Support\ServiceProvider;
use RefactorCircus\Almanac\Domains\Document\DocumentServiceProvider;
use RefactorCircus\Almanac\Domains\Eval\EvalServiceProvider;
use RefactorCircus\Almanac\Domains\Index\IndexServiceProvider;
use RefactorCircus\Almanac\Domains\Ingest\IngestServiceProvider;
use RefactorCircus\Almanac\Domains\Library\LibraryServiceProvider;
use RefactorCircus\Almanac\Domains\Search\SearchServiceProvider;

/**
 * Registers every domain module's service provider.
 */
class DomainServiceProvider extends ServiceProvider
{
    /**
     * @var list<class-string<ServiceProvider>>
     */
    private const array PROVIDERS = [
        LibraryServiceProvider::class,
        DocumentServiceProvider::class,
        IndexServiceProvider::class,
        IngestServiceProvider::class,
        EvalServiceProvider::class,
        SearchServiceProvider::class,
    ];

    public function register(): void
    {
        foreach (self::PROVIDERS as $provider) {
            $this->app->register($provider);
        }
    }
}
