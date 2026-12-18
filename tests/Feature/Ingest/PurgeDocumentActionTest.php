<?php

declare(strict_types=1);

require_once __DIR__.'/Helpers.php';

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Ingest\Actions\PurgeDocumentAction;
use RefactorCircus\Almanac\Domains\Ingest\Actions\ReconcileDocumentAction;
use RefactorCircus\Almanac\Domains\Ingest\Data\PurgeDocumentData;
use RefactorCircus\Impex\Impex;
use RefactorCircus\Impex\Testing\Flows;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel as TarmacDocumentModel;
use RefactorCircus\Tarmac\Facades\Tarmac;

it('removes the document from every generation, retired ones included, and deletes its rows', function (): void {
    $live = ingestGeneration();
    $document = DocumentModel::factory()->published()->withChunks(2, VersionStatus::Indexed)->create();
    app(ReconcileDocumentAction::class)->execute(['document' => $document->uuid]);
    $retired = IndexGenerationModel::factory()->retired()->create();
    $this->search->createIndex($retired->name, []);
    $this->search->bulk([['index' => ['_index' => $retired->name, '_id' => 'x']], ['document' => $document->uuid]]);
    IndexGenerationModel::factory()->retired()->create(['name' => 'almanac-deleted']);

    app(PurgeDocumentAction::class)->execute($document, PurgeDocumentData::from([]));

    expect($this->search->documents($live->name))->toBe([])
        ->and($this->search->documents($retired->name))->toBe([])
        ->and(DocumentModel::withTrashed()->find($document->id))->toBeNull()
        ->and(DocumentChunkModel::query()->count())->toBe(0);
});

it('purges the Tarmac documents too when asked', function (): void {
    config()->set('queue.default', 'sync');
    ingestGeneration();
    Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();
    Flows::assertCompleted(app(Impex::class)->run('almanac:index-document', [$document->uuid, $document->version_key]));

    app(PurgeDocumentAction::class)->execute($document->refresh(), PurgeDocumentData::from([]));
    expect(TarmacDocumentModel::query()->count())->toBe(1);

    $second = ingestDiskDocument('second');
    Flows::assertCompleted(app(Impex::class)->run('almanac:index-document', [$second->uuid, $second->version_key]));
    app(PurgeDocumentAction::class)->execute($second->refresh(), PurgeDocumentData::from(['purge_tarmac' => true]));

    expect(TarmacDocumentModel::query()->count())->toBe(1);
});
