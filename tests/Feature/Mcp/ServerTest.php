<?php

declare(strict_types=1);

use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Almanac\Mcp\AlmanacServer;

/**
 * The declared tools by name.
 *
 * @return array<string, array<string, mixed>>
 */
function almanacTools(): array
{
    return collect((new AlmanacServer(new FakeTransporter))->createContext()->tools())
        ->filter(fn (mixed $tool): bool => $tool instanceof Tool)
        ->mapWithKeys(fn (Tool $tool): array => [$tool->name() => $tool->toArray()])
        ->all();
}

it('declares the read tools read-only and closed-world, and the write tools by what they destroy', function (): void {
    $tools = almanacTools();
    $read = ['retrieve-passages-tool', 'search-documents-tool', 'read-document-tool', 'list-filter-values-tool', 'list-collections-tool', 'show-document-tool', 'list-documents-tool', 'list-eval-runs-tool'];

    expect(array_keys($tools))->toContain(...$read, ...['register-document-tool', 'ingest-document-tool', 'withdraw-document-tool', 'delete-document-tool']);

    foreach ($read as $name) {
        expect($tools[$name]['annotations'])->toMatchArray(['readOnlyHint' => true, 'openWorldHint' => false])
            ->and($tools[$name])->toHaveKey('outputSchema');
    }

    expect($tools['register-document-tool']['annotations'])->toMatchArray(['destructiveHint' => false, 'idempotentHint' => true])
        ->and($tools['ingest-document-tool']['annotations'])->toMatchArray(['destructiveHint' => false])
        ->and($tools['withdraw-document-tool']['annotations'])->toMatchArray(['destructiveHint' => true])
        ->and($tools['delete-document-tool']['annotations'])->toMatchArray(['destructiveHint' => true])
        ->and($tools['retrieve-passages-tool']['description'])->toContain('cite')
        ->and($tools['retrieve-passages-tool']['inputSchema']['properties']['filters']['properties'])->toHaveKeys(['manufacturer', 'type', 'topic'])
        ->and($tools['retrieve-passages-tool']['inputSchema']['properties']['boosts']['properties'])->toHaveKeys(['product_line']);
});

it('declares the page and chunk resource templates', function (): void {
    $templates = collect((new AlmanacServer(new FakeTransporter))->createContext()->resourceTemplates())
        ->map(fn (mixed $resource): string => (string) $resource->uriTemplate())
        ->values()
        ->all();

    expect($templates)->toBe(['almanac://{collection}/{slug}/pages/{page}', 'almanac://{collection}/{slug}/chunks/{chunk}']);
});

it('offers the history tool once, only while its flag is on and Almanac audits', function (): void {
    $server = new AlmanacServer(new FakeTransporter);
    $server->createContext();
    $names = collect($server->createContext()->tools())->map(fn (mixed $tool): string => $tool instanceof Tool ? $tool->name() : '')->all();

    expect(array_count_values($names)['list-almanac-history-tool'] ?? 0)->toBe(1);

    config()->set('almanac.keen.history.mcp', false);
    expect(array_keys(almanacTools()))->not->toContain('list-almanac-history-tool');

    config()->set('almanac.keen.history.mcp', true);
    config()->set('almanac.audit.enabled', false);
    expect(array_keys(almanacTools()))->not->toContain('list-almanac-history-tool');
});
