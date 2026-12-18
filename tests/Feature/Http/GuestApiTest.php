<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Almanac\Tests\Support\Hits;

/**
 * Turn guests on and register the guest-capable routes again, as a host
 * with `search.guests` on boots them.
 */
function welcomeGuests(): void
{
    config()->set('almanac.search.guests', true);

    Route::prefix('api/almanac')->middleware(['api', 'auth:api'])->name('almanac.')->group(function (): void {
        require __DIR__.'/../../../src/Domains/Search/routes.php';
        require __DIR__.'/../../../src/Domains/Library/routes.php';
    });

    app('router')->getRoutes()->refreshNameLookups();
}

it('lets guests search, retrieve, read and list collections when guests are on, as public-only readers', function (): void {
    welcomeGuests();
    $this->search->respondWith(
        FakeSearchClient::response([Hits::document()]),
        Hits::facets([]),
        FakeSearchClient::response([Hits::chunk('alpha', 0)]),
        FakeSearchClient::response([Hits::chunk('alpha', 0)]),
        FakeSearchClient::response([Hits::chunk('alpha', 0)]),
    );

    $this->postJson(route('almanac.search'), ['query' => 'closer'])->assertOk()->assertJsonPath('results.0.document', 'door-closer');
    $this->postJson(route('almanac.retrieve'), ['query' => 'setup'])->assertOk()->assertJsonCount(1, 'passages');
    $this->getJson(route('almanac.chunks.show', ['chunk' => 'uuid-alpha:0']))->assertOk();
    $this->getJson(route('almanac.collections.index'))->assertOk();

    expect(json_encode($this->search->searchBodies()[0]))->toContain('{"terms":{"visibility":["public"]}}');
});

it('keeps every other route signed-in only when guests are on', function (): void {
    welcomeGuests();
    $document = DocumentModel::factory()->published()->create();

    $this->getJson(route('almanac.documents.index'))->assertUnauthorized();
    $this->getJson(route('almanac.documents.show', ['document' => $document->uuid]))->assertUnauthorized();
    $this->getJson(route('almanac.generations.index'))->assertUnauthorized();
    $this->getJson(route('almanac.evals.index'))->assertUnauthorized();
});
