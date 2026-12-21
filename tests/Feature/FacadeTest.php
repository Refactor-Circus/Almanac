<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Index\Actions\CreateGenerationAction;
use RefactorCircus\Almanac\Domains\Ingest\Flows\IngestDocumentsFlow;
use RefactorCircus\Almanac\Facades\Almanac;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Almanac\Tests\Support\Hits;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Tarmac\Domains\Parse\Testing\FakeParser;

it('registers, searches, retrieves and reads through the facade, a null actor reading as a guest who, with guests off, reads nothing', function (): void {
    $document = Almanac::register(['collection' => 'manuals', 'slug' => 'door-closer', 'title' => 'Door closer guide', 'source_type' => 'inline']);

    $this->search->respondWith(
        FakeSearchClient::response([Hits::document()]),
        Hits::facets([]),
        FakeSearchClient::response([Hits::chunk('alpha', 0)]),
        FakeSearchClient::response([Hits::chunk('alpha', 0)]),
        FakeSearchClient::response([Hits::chunk('alpha', 0)]),
    );

    expect($document->wasRecentlyCreated)->toBeTrue()
        ->and(Almanac::search(['query' => 'closer'])->results[0]->document)->toBe('door-closer')
        ->and(Almanac::retrieve(['query' => 'setup'])->passages)->toHaveCount(1)
        ->and(Almanac::read(['chunk' => 'uuid-alpha:0'])->document)->toBe('alpha')
        ->and(json_encode($this->search->searchBodies()[0]))->toContain('{"bool":{"must_not":[{"match_all":{}}]}}');
});

it('names a collection, the default one, and the generations', function (): void {
    app(CreateGenerationAction::class)->execute(null, true);

    expect(Almanac::collection()->key)->toBe('manuals')
        ->and(Almanac::collection('notes')->label)->toBe('Notes')
        ->and(Almanac::generations())->toHaveCount(1);
});

it('starts an ingest run on the queue and fakes the parser through Tarmac', function (): void {
    $run = Almanac::ingest(documents: ['door-closer'], rechunk: true);

    expect($run)->toBeInstanceOf(RunModel::class)
        ->and($run->flow)->toBe(IngestDocumentsFlow::SLUG)
        ->and(Almanac::fakeParser(['One line.']))->toBeInstanceOf(FakeParser::class)
        ->and(config('tarmac.parser'))->toBe('fake');
});
