<?php

declare(strict_types=1);

require_once __DIR__.'/Helpers.php';

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Ingest\Actions\WriteDocumentChunksAction;
use RefactorCircus\Impex\Domains\Run\Data\Resume;
use RefactorCircus\Impex\Domains\Run\Data\StepDeadline;

beforeEach(function (): void {
    $this->generation = ingestGeneration();
    config()->set('almanac.ingest.bulk_size', 2);
});

it('writes every chunk, marks the version indexed and supersedes the version it replaces', function (): void {
    $document = DocumentModel::factory()->published()->withChunks(5)->create();
    $older = DocumentVersionModel::query()->create(['document_id' => $document->id, 'version_key' => 'stamp:old', 'status' => VersionStatus::Indexed]);

    $result = app(WriteDocumentChunksAction::class)->execute($document->uuid, $document->version_key);

    expect($result)->toBe(['status' => 'indexed', 'written' => 5, 'unchanged' => 0, 'removed' => 0])
        ->and($document->currentVersion()->status)->toBe(VersionStatus::Indexed)
        ->and($document->currentVersion()->chunks_written)->toBe(5)
        ->and($older->refresh()->status)->toBe(VersionStatus::Superseded);
});

it('checkpoints with a cursor of the next ordinal and the version key when out of time', function (): void {
    $document = DocumentModel::factory()->published()->withChunks(5)->create();
    $action = app(WriteDocumentChunksAction::class);
    $action->withCheckpoint(null, StepDeadline::in(0, 0));

    $resume = $action->execute($document->uuid, $document->version_key);

    expect($resume)->toBeInstanceOf(Resume::class)
        ->and($resume->cursor)->toBe('2:'.$document->version_key)
        ->and($document->currentVersion()->chunks_written)->toBe(2)
        ->and($document->currentVersion()->status)->toBe(VersionStatus::Chunked)
        ->and($this->search->documents($this->generation->name))->toHaveCount(2);

    $resumed = app(WriteDocumentChunksAction::class);
    $resumed->withCheckpoint($resume->cursor, StepDeadline::in(600));

    expect($resumed->execute($document->uuid, $document->version_key))->toMatchArray(['status' => 'indexed', 'written' => 3])
        ->and($this->search->documents($this->generation->name))->toHaveCount(5);
});

it('starts again from zero when the cursor was taken for another version', function (): void {
    $document = DocumentModel::factory()->published()->withChunks(3)->create();
    $action = app(WriteDocumentChunksAction::class);
    $action->withCheckpoint('2:stamp:old', StepDeadline::in(600));

    expect($action->execute($document->uuid, $document->version_key))->toMatchArray(['written' => 3]);
});

it('stands down when the version is no longer current', function (): void {
    $document = DocumentModel::factory()->published()->withChunks(3)->create();

    expect(app(WriteDocumentChunksAction::class)->execute($document->uuid, 'stamp:stale'))->toMatchArray(['status' => 'superseded', 'written' => 0])
        ->and($this->search->calls('bulk'))->toBe([]);
});
