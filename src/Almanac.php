<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac;

use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Library\Support\DromedarySource;
use RefactorCircus\Almanac\Testing\FakeSearchClient;

/**
 * Almanac's entry point. Thin: every method delegates to an action or a
 * service, which work without it.
 */
final class Almanac
{
    /**
     * A Dromedary source config for the index (AC 86). Refused unless every
     * collection is public-only, or the host has restricted the read key to
     * public documents and says so with `assumeRestrictedKey`.
     *
     * @return array{driver: string, connection: string, label: string, only: list<string>, hidden_columns: list<string>, share_rows: bool, notes: string}
     */
    public function dromedarySource(string $label = 'Documents', bool $assumeRestrictedKey = false): array
    {
        return app(DromedarySource::class)->config($label, $assumeRestrictedKey);
    }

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
