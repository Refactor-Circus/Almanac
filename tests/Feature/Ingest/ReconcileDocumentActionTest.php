<?php

declare(strict_types=1);

require_once __DIR__.'/Helpers.php';

use RefactorCircus\Almanac\Domains\Document\Actions\WithdrawDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Ingest\Actions\ReconcileDocumentAction;
use RefactorCircus\Almanac\Domains\Ingest\Flows\IndexDocumentFlow;
use RefactorCircus\Almanac\Domains\Ingest\Services\VersionChunker;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Facades\Tarmac;

beforeEach(function (): void {
    config()->set('queue.default', 'sync');
    $this->generation = ingestGeneration();
});

/**
 * @return array{document: string, outcome: string, written: int, unchanged: int, removed: int}
 */
function reconcile(DocumentModel $document, bool $reparse = false, bool $rechunk = false): array
{
    return app(ReconcileDocumentAction::class)->execute(['document' => $document->uuid, 'reparse' => $reparse, 'rechunk' => $rechunk]);
}

it('writes the stored chunks of a current version, then finds them unchanged', function (): void {
    $document = DocumentModel::factory()->published()->withChunks(3)->create();

    expect(reconcile($document))->toMatchArray(['outcome' => 'written', 'written' => 3, 'unchanged' => 0])
        ->and($document->currentVersion()->status)->toBe(VersionStatus::Indexed)
        ->and(reconcile($document))->toMatchArray(['outcome' => 'written', 'written' => 0, 'unchanged' => 3]);
});

it('removes a document that is no longer published, or gone, from every write target', function (): void {
    $document = DocumentModel::factory()->published()->withChunks(2)->create();
    reconcile($document);
    app(WithdrawDocumentAction::class)->execute($document);

    $this->search->bulk(collect($this->search->documents($this->generation->name))->flatMap(fn (array $chunk, string $id): array => [['index' => ['_index' => $this->generation->name, '_id' => $id]], $chunk])->all());

    expect(reconcile($document->refresh())['outcome'])->toBe('removed')
        ->and($this->search->documents($this->generation->name))->toBe([])
        ->and(app(ReconcileDocumentAction::class)->execute(['document' => 'missing-uuid'])['outcome'])->toBe('removed');
});

it('starts an index run for a version without chunks, and only one', function (): void {
    Tarmac::fakeParser(ingestParsed());
    config()->set('tarmac.flows.sync', false);
    config()->set('queue.default', 'null');
    $document = ingestDiskDocument();

    expect(reconcile($document)['outcome'])->toBe('started')
        ->and(reconcile($document)['outcome'])->toBe('started')
        ->and(RunModel::query()->where('flow', IndexDocumentFlow::SLUG)->count())->toBe(1);
});

it('re-chunks from the stored parse when the chunks are stale, or on request', function (): void {
    Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();
    expect(reconcile($document)['outcome'])->toBe('started')
        ->and($document->currentVersion()->status)->toBe(VersionStatus::Indexed);

    $document->currentVersion()->forceFill(['chunker_hash' => 'stale'])->save();

    expect(reconcile($document))->toMatchArray(['outcome' => 'rechunked', 'written' => 0, 'unchanged' => 2])
        ->and($document->currentVersion()->chunker_hash)->toBe(app(VersionChunker::class)->settings($document)->hash())
        ->and(reconcile($document, rechunk: true)['outcome'])->toBe('rechunked')
        ->and(ParseModel::query()->count())->toBe(1);
});

it('re-parses on request', function (): void {
    Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();
    reconcile($document);

    expect(reconcile($document, reparse: true)['outcome'])->toBe('started')
        ->and(ParseModel::query()->count())->toBe(2);
});

it('hands a large document to its own run', function (): void {
    config()->set('almanac.ingest.large_document_chunks', 2);
    config()->set('queue.default', 'null');
    $document = DocumentModel::factory()->published()->withChunks(3)->create();

    expect(reconcile($document)['outcome'])->toBe('started')
        ->and(RunModel::query()->where('flow', IndexDocumentFlow::SLUG)->sole()->idempotency_key)->toStartWith('write:'.$document->uuid);
});
