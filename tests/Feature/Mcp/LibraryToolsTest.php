<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Eval\Actions\ImportEvalSetAction;
use RefactorCircus\Almanac\Domains\Eval\Actions\RunEvalAction;
use RefactorCircus\Almanac\Domains\Eval\Data\ImportEvalSetData;
use RefactorCircus\Almanac\Domains\Eval\Data\RunEvalData;
use RefactorCircus\Almanac\Domains\Eval\Mcp\Tools\ListEvalRunsTool;
use RefactorCircus\Almanac\Domains\Library\Mcp\Tools\ListCollectionsTool;
use RefactorCircus\Almanac\Domains\Library\Mcp\Tools\ListFilterValuesTool;
use RefactorCircus\Almanac\Tests\Support\Hits;
use RefactorCircus\Almanac\Tests\Support\Mcp;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('lists the collections and a collection\'s filter values', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
    $this->search->respondWith(Hits::facets(['manufacturer' => ['Acme' => 3], 'product_line' => [], 'type' => ['Instructions' => 2], 'topic' => []]));

    expect(array_column(Mcp::structured(Mcp::call(ListCollectionsTool::class)->assertOk())['data'], 'collection'))->toBe(['manuals', 'policies', 'notes']);

    $response = Mcp::call(ListFilterValuesTool::class, ['collection' => 'manuals'])->assertOk();

    expect(Mcp::summary($response))->toStartWith('Filter values in manuals: ')->toContain('Use the values exactly as listed.')
        ->and(Mcp::structured($response)['facets']['manufacturer'])->toBe([['value' => 'Acme', 'documents' => 3]]);

    Mcp::call(ListFilterValuesTool::class, ['collection' => 'nowhere'])->assertHasErrors(['The collection [nowhere] does not exist']);
});

it('lists an eval set\'s runs with their metrics', function (): void {
    $this->actingAs(admin());
    $set = app(ImportEvalSetAction::class)->execute(ImportEvalSetData::from(['set' => 'hardware', 'format' => 'jsonl', 'contents' => json_encode(['id' => 'q1', 'query' => 'closer', 'judgments' => ['door-closer' => 3]])]));
    $run = app(RunEvalAction::class)->execute($set, RunEvalData::from(['index' => 'almanac']));

    $structured = Mcp::structured(Mcp::call(ListEvalRunsTool::class, ['set' => 'hardware'])->assertOk());

    expect($structured['set'])->toBe('hardware')
        ->and($structured['primary_metric'])->toBe('ndcg@10')
        ->and($structured['data'][0]['id'])->toBe($run->uuid)
        ->and($structured['data'][0]['metrics'])->toHaveKey('overall');

    Mcp::call(ListEvalRunsTool::class, ['set' => 'nope'])->assertHasErrors(['Not found.']);

    FakePermissions::install();
    $this->actingAs(member());

    Mcp::call(ListEvalRunsTool::class, ['set' => 'hardware'])->assertHasErrors(['Unauthorized.']);
});
