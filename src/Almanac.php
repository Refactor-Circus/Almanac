<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac;

use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Testing\FakeSearchClient;

/**
 * Almanac's entry point. Thin: every method delegates to an action or a
 * service, which work without it.
 */
final class Almanac
{
    /**
     * Swap the SearchClient for an in-memory fake that records every
     * request; nothing reaches a cluster.
     */
    public function fakeSearchClient(): FakeSearchClient
    {
        $fake = new FakeSearchClient;

        app()->instance(SearchClient::class, $fake);

        return $fake;
    }
}
