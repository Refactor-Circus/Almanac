<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Search\Mcp\Resources\ChunkResource;
use RefactorCircus\Almanac\Domains\Search\Mcp\Resources\PageResource;
use RefactorCircus\Almanac\Domains\Search\Mcp\Tools\ReadDocumentTool;
use RefactorCircus\Almanac\Domains\Search\Mcp\Tools\RetrievePassagesTool;
use RefactorCircus\Almanac\Domains\Search\Mcp\Tools\SearchDocumentsTool;
use RefactorCircus\Almanac\Mcp\AlmanacServer;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Almanac\Tests\Support\Hits;
use RefactorCircus\Almanac\Tests\Support\Mcp;
use RefactorCircus\Keystone\Testing\FakePermissions;

beforeEach(function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
});

it('retrieves passages with a summary, structured content in its schema, and one link per cited page', function (): void {
    $this->search->respondWith(FakeSearchClient::response([Hits::chunk('alpha', 0), Hits::chunk('alpha', 1), Hits::chunk('beta', 0)]));

    $response = Mcp::call(RetrievePassagesTool::class, ['query' => 'setup', 'filters' => ['manufacturer' => ['Acme', 'Bolt']], 'mode' => 'lexical'])->assertOk();
    $structured = Mcp::structured($response);
    $links = Mcp::blocks($response, 'resource_link');

    expect(Mcp::summary($response))->toStartWith('Retrieved 3 passages from 2 documents in manuals (filters: manufacturer = Acme or Bolt, mode lexical')
        ->toContain('Cite each passage by its citation')
        ->and($structured['passages'][0])->toMatchArray(['n' => 1, 'document' => 'alpha'])
        ->and($structured['passages'][0])->not->toHaveKey('blocks')
        ->and(array_column($links, 'uri'))->toBe(['almanac://manuals/alpha/pages/1', 'almanac://manuals/alpha/pages/2', 'almanac://manuals/beta/pages/1'])
        ->and($links[0])->toMatchArray(['name' => 'alpha p. 1', 'mimeType' => 'application/json', 'annotations' => ['audience' => ['assistant']]])
        ->and(array_map(fn (string $text): mixed => json_decode($text, true), array_column(Mcp::blocks($response, 'text'), 'text')))->toContain($structured);
});

it('tells the agent to list filter values when a filtered first page is empty', function (): void {
    $this->search->respondWith(FakeSearchClient::response([]), Hits::facets([]));

    $response = Mcp::call(SearchDocumentsTool::class, ['query' => 'closer', 'filters' => ['manufacturer' => ['Acmee']]])->assertOk();

    expect(Mcp::summary($response))->toStartWith('No documents matched in manuals (filters: manufacturer = Acmee')
        ->toContain('list the filter values first (list-filter-values-tool), then search again.');
});

it('drops passages from the end to stay under the output budget and says how many', function (): void {
    config()->set('almanac.mcp.max_output_bytes', 3000);
    $long = str_repeat('Torque the arm bolts evenly. ', 20);
    $this->search->respondWith(FakeSearchClient::response([
        Hits::chunk('alpha', 0, ['body' => $long]),
        Hits::chunk('beta', 0, ['body' => $long]),
        Hits::chunk('gamma', 0, ['body' => $long]),
    ]));

    $response = Mcp::call(RetrievePassagesTool::class, ['query' => 'torque'])->assertOk();
    $structured = Mcp::structured($response);

    expect($structured['omitted'])->toBeGreaterThan(0)
        ->and(count($structured['passages']) + $structured['omitted'])->toBe(3)
        ->and(strlen(json_encode($structured)))->toBeLessThanOrEqual(3000)
        ->and(Mcp::summary($response))->toContain($structured['omitted'].' passage')
        ->toContain('left out to stay under the 2 KiB output limit');
});

it('reads around a passage by chunk, and a page through the resource template', function (): void {
    $this->search->respondWith(
        FakeSearchClient::response([Hits::chunk('valve', 4)]),
        FakeSearchClient::response([Hits::chunk('valve', 3), Hits::chunk('valve', 4), Hits::chunk('valve', 5)]),
    );

    $response = Mcp::call(ReadDocumentTool::class, ['chunk' => 'uuid-valve:4', 'before' => 1, 'after' => 1])->assertOk();

    expect(Mcp::summary($response))->toStartWith('Read 3 passages of valve in manuals, pages 4–6.')
        ->and(Mcp::structured($response)['passages'])->toHaveCount(3);

    DocumentModel::factory()->published()->create(['slug' => 'valve']);
    $this->search->respondWith(FakeSearchClient::response([Hits::chunk('valve', 2)]));

    $page = AlmanacServer::resource(PageResource::class, ['collection' => 'manuals', 'slug' => 'valve', 'page' => 3])->assertOk();
    $contents = (fn (): array => $this->response->toArray()['result']['contents'])->call($page);

    expect(json_decode($contents[0]['text'], true)['passages'][0]['pages'])->toBe(['start' => 3, 'end' => 3])
        ->and($contents[0]['uri'])->toBe('almanac://manuals/valve/pages/3');

    $this->search->respondWith(FakeSearchClient::response([Hits::chunk('valve', 4)]));

    AlmanacServer::resource(ChunkResource::class, ['collection' => 'manuals', 'slug' => 'valve', 'chunk' => 'uuid-valve:4'])->assertOk();
});

it('answers an unknown collection, a passage it cannot find and a cluster outage as tool errors with a next step', function (): void {
    Mcp::call(RetrievePassagesTool::class, ['query' => 'x', 'collection' => 'nowhere'])
        ->assertHasErrors(['The collection [nowhere] does not exist; the collections are manuals, policies, notes.']);

    Mcp::call(ReadDocumentTool::class, ['chunk' => 'uuid-secret:1'])
        ->assertHasErrors(['The passage [uuid-secret:1] does not exist, or you cannot read it.']);

    $this->search->failOn('msearch');

    Mcp::call(SearchDocumentsTool::class, ['query' => 'x'])
        ->assertHasErrors(['The search cluster did not answer [msearch]; retry in a minute.']);
});

it('answers invalid arguments as a tool error naming the field', function (): void {
    Mcp::call(RetrievePassagesTool::class, ['top_k' => 0])->assertHasErrors(['query']);
    Mcp::call(SearchDocumentsTool::class, ['mode' => 'fuzzy'])->assertHasErrors(['mode']);
});

it('refuses a signed-in caller without search, and a guest while guests are off', function (): void {
    FakePermissions::install();
    $this->actingAs(user());

    Mcp::call(RetrievePassagesTool::class, ['query' => 'x'])->assertHasErrors(['Unauthorized.']);

    auth()->logout();

    Mcp::call(SearchDocumentsTool::class, ['query' => 'x'])->assertHasErrors(['Unauthorized.']);
});
