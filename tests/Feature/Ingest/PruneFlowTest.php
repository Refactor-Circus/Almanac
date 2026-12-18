<?php

declare(strict_types=1);

require_once __DIR__.'/Helpers.php';

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Ingest\Flows\PruneFlow;
use RefactorCircus\Impex\Impex;
use RefactorCircus\Impex\Testing\Flows;

it('deletes documents trashed past retention and versions superseded past retention', function (): void {
    ingestGeneration();
    config()->set('almanac.retention.trashed_days', 30);
    config()->set('almanac.retention.superseded_days', 30);
    $old = DocumentModel::factory()->published()->withChunks(1)->create();
    $recent = DocumentModel::factory()->published()->create();
    $kept = DocumentModel::factory()->published()->create();
    $old->delete();
    DocumentModel::withTrashed()->whereKey($old->id)->update(['deleted_at' => now()->subDays(31)]);
    $recent->delete();
    $stale = DocumentVersionModel::query()->create(['document_id' => $kept->id, 'version_key' => 'a', 'status' => VersionStatus::Superseded]);
    $fresh = DocumentVersionModel::query()->create(['document_id' => $kept->id, 'version_key' => 'b', 'status' => VersionStatus::Superseded]);
    DocumentVersionModel::query()->whereKey($stale->id)->update(['updated_at' => now()->subDays(31)]);

    $run = Flows::assertCompleted(Flows::run(PruneFlow::SLUG));

    expect(app(Impex::class)->result($run))->toBe(['documents' => 1, 'versions' => 1])
        ->and(DocumentModel::withTrashed()->find($old->id))->toBeNull()
        ->and(DocumentModel::withTrashed()->find($recent->id))->not->toBeNull()
        ->and(DocumentVersionModel::query()->find($stale->id))->toBeNull()
        ->and(DocumentVersionModel::query()->find($fresh->id))->not->toBeNull()
        ->and($this->search->calls('deleteWhere'))->not->toBeEmpty();
});
