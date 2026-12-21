<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Almanac\Tests\Support\Hits;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('searches documents, with block boxes on HTTP', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
    $this->search->respondWith(FakeSearchClient::response([Hits::document()]), Hits::facets(['manufacturer' => ['Acme' => 3]]));

    $this->postJson(route('almanac.search'), ['query' => 'adjust backcheck', 'filters' => ['manufacturer' => ['Acme']]])
        ->assertOk()
        ->assertJsonPath('collection', 'manuals')
        ->assertJsonPath('results.0.document', 'door-closer')
        ->assertJsonPath('results.0.passages.0.citation.label', 'Door closer guide, pp. 14–15 § Adjusting the backcheck')
        ->assertJsonPath('results.0.passages.0.blocks.0.ref', 'p14-b6')
        ->assertJsonPath('facets.manufacturer.0', ['value' => 'Acme', 'documents' => 3])
        ->assertJsonPath('mode', 'hybrid');
});

it('retrieves passages under the token budget', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
    $this->search->respondWith(FakeSearchClient::response([Hits::chunk('alpha', 0), Hits::chunk('beta', 0), Hits::chunk('gamma', 0)]));

    $this->postJson(route('almanac.retrieve'), ['query' => 'setup', 'token_budget' => 250, 'format' => 'context'])
        ->assertOk()
        ->assertJsonCount(2, 'passages')
        ->assertJsonPath('passages.0.n', 1)
        ->assertJsonPath('sources.1.document', 'beta')
        ->assertJsonPath('truncated', true)
        ->assertJsonPath('context', fn (string $context): bool => str_starts_with($context, '[1] Alpha guide, p. 1 § Setup'));
});

it('reads a chunk with its neighbours, and a page of a document by its id', function (): void {
    $permissions = FakePermissions::install();
    $this->actingAs(member(permissions: $permissions));
    $this->search->respondWith(
        FakeSearchClient::response([Hits::chunk('valve', 4)]),
        FakeSearchClient::response([Hits::chunk('valve', 3), Hits::chunk('valve', 4), Hits::chunk('valve', 5)]),
    );

    $this->getJson(route('almanac.chunks.show', ['chunk' => 'uuid-valve:4', 'before' => 1, 'after' => 1, 'search_id' => 's-1']))
        ->assertOk()
        ->assertJsonPath('search_id', 's-1')
        ->assertJsonPath('document', 'valve')
        ->assertJsonCount(3, 'passages');

    $document = DocumentModel::factory()->published()->create(['slug' => 'valve']);
    $this->search->respondWith(FakeSearchClient::response([Hits::chunk('valve', 6)]));

    $this->getJson(route('almanac.documents.pages.show', ['document' => $document->uuid, 'page' => 7]))
        ->assertOk()
        ->assertJsonPath('passages.0.pages', ['start' => 7, 'end' => 7]);

    expect(json_encode($this->search->searchBodies()[2]))->toContain('"slug":"valve"');
});

it('answers a passage it cannot find, or one the caller may not read, as not found', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));

    $this->getJson(route('almanac.chunks.show', ['chunk' => 'uuid-secret:1']))
        ->assertNotFound()
        ->assertJsonPath('message', 'The passage [uuid-secret:1] does not exist, or you cannot read it.');
});

it('rejects invalid input with the Data rules', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));

    $this->postJson(route('almanac.retrieve'), ['top_k' => 0])->assertUnprocessable()->assertJsonValidationErrors(['query', 'top_k']);
    $this->postJson(route('almanac.search'), ['collection' => 'nowhere', 'query' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['collection']);
    $this->postJson(route('almanac.search'), ['mode' => 'fuzzy'])->assertUnprocessable()->assertJsonValidationErrors(['mode']);
});

it('answers a cluster outage with 503 and a sentence to act on', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
    $this->search->failOn('msearch');

    $this->postJson(route('almanac.search'), ['query' => 'valve'])
        ->assertStatus(503)
        ->assertJsonPath('message', 'The search cluster did not answer [msearch]; retry in a minute.');
});

it('refuses a guest while guests are off, and a signed-in caller without search', function (): void {
    $this->postJson(route('almanac.search'), ['query' => 'x'])->assertUnauthorized();
    $this->postJson(route('almanac.retrieve'), ['query' => 'x'])->assertUnauthorized();
    $this->getJson(route('almanac.chunks.show', ['chunk' => 'k']))->assertUnauthorized();
    $this->getJson(route('almanac.documents.pages.show', ['document' => 'd', 'page' => 1]))->assertUnauthorized();

    FakePermissions::install();
    $this->actingAs(user());

    $this->postJson(route('almanac.search'), ['query' => 'x'])->assertForbidden();
    $this->postJson(route('almanac.retrieve'), ['query' => 'x'])->assertForbidden();
});
