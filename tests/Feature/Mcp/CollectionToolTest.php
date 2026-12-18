<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;
use RefactorCircus\Almanac\Mcp\AlmanacServer;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Almanac\Tests\Support\Hits;
use RefactorCircus\Almanac\Tests\Support\Mcp;
use RefactorCircus\Keystone\Testing\FakePermissions;

/**
 * Give the manuals collection its own tool, as a host configures it.
 *
 * @param  array<string, mixed>  $tool
 */
function manualsTool(array $tool): void
{
    config()->set('almanac.collections.manuals.tool', $tool);
    app()->forgetInstance(Library::class);
}

it('declares one tool per configured collection, with flat renamed filters and facet keys from config', function (): void {
    manualsTool(['kind' => 'search', 'name' => 'find-manuals-tool', 'title' => 'Find manuals', 'parameters' => ['query' => 'question', 'manufacturer' => 'brand']]);

    $tool = collect((new AlmanacServer(new FakeTransporter))->createContext()->tools())
        ->first(fn (mixed $tool): bool => $tool instanceof Tool && $tool->name() === 'find-manuals-tool');
    $declared = $tool->toArray();

    expect($declared['title'])->toBe('Find manuals')
        ->and($declared['description'])->toContain('never cite a document you did not retrieve')
        ->and($declared['annotations'])->toMatchArray(['readOnlyHint' => true, 'openWorldHint' => false])
        ->and($declared['inputSchema']['properties'])->toHaveKeys(['question', 'brand', 'product_line', 'type', 'topic'])
        ->not->toHaveKeys(['query', 'filters', 'boosts', 'collection'])
        ->and($declared['inputSchema']['properties']['brand'])->toMatchArray(['type' => 'array', 'items' => ['type' => 'string']])
        ->and(array_keys($declared['outputSchema']['properties']['facets']['properties']))->toBe(['manufacturer', 'product_line', 'type', 'topic']);
});

it('maps the flat arguments back to the collection\'s filters and boosts', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
    manualsTool(['parameters' => ['manufacturer' => 'brand']]);
    $this->search->respondWith(FakeSearchClient::response([Hits::chunk('alpha', 0)]));
    $tool = collect((new AlmanacServer(new FakeTransporter))->createContext()->tools())
        ->first(fn (mixed $tool): bool => $tool instanceof Tool && $tool->name() === 'retrieve-manuals-tool');

    $response = Mcp::call($tool, ['query' => 'setup', 'brand' => ['Acme'], 'product_line' => ['4040XP']])->assertOk();
    $body = json_encode($this->search->searchBodies()[0]);

    expect(Mcp::summary($response))->toContain('filters: manufacturer = Acme, boosts: product_line = 4040XP')
        ->and($body)->toContain('"manufacturer":{"query":"Acme"')
        ->and($body)->toContain('"product_line":{"query":"4040XP"');
});

it('refuses a collection tool kind it does not know', function (): void {
    manualsTool(['kind' => 'chat']);

    expect(fn () => (new AlmanacServer(new FakeTransporter))->createContext())
        ->toThrow(ConfigurationException::class, 'almanac.collections.manuals.tool.kind');
});
