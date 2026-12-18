<?php

declare(strict_types=1);

require_once __DIR__.'/Helpers.php';

use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Document\Actions\WithdrawDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Ingest\Flows\IngestDocumentsFlow;
use RefactorCircus\Almanac\Domains\Ingest\Flows\SweepDocumentsFlow;
use RefactorCircus\Almanac\Domains\Ingest\Support\ImportWindow;
use RefactorCircus\Impex\Domains\Run\Enums\RunStatus;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Impex\Impex;
use RefactorCircus\Impex\Testing\Flows;
use RefactorCircus\Tarmac\Facades\Tarmac;

beforeEach(function (): void {
    config()->set('queue.default', 'sync');
});

function olderRun(string $flow, RunStatus $status, ?Carbon $createdAt = null): RunModel
{
    $run = RunModel::query()->forceCreate(['flow' => $flow, 'flow_class' => IngestDocumentsFlow::class, 'status' => $status, 'trigger' => 'code', 'input' => ['value' => []]]);

    if ($createdAt !== null) {
        $run->forceFill(['created_at' => $createdAt])->save();
    }

    return $run;
}

it('reconciles every candidate in one batch and counts each outcome', function (): void {
    $generation = ingestGeneration();
    Tarmac::fakeParser(ingestParsed());
    $chunked = DocumentModel::factory()->published()->withChunks(3)->create();
    $new = ingestDiskDocument();
    $gone = DocumentModel::factory()->published()->withChunks(1, VersionStatus::Indexed)->create();
    app(WithdrawDocumentAction::class)->execute($gone);

    $run = Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG, ['initial' => true]));
    $result = app(Impex::class)->result($run);

    expect($result)->toMatchArray([
        'documents' => 3,
        'chunks_written' => 3,
        'removed' => 1,
        'started' => 1,
        'failed' => 0,
    ])->and($result['batch_id'])->toBeString()
        ->and($new->currentVersion()->status)->toBe(VersionStatus::Indexed)
        ->and($chunked->currentVersion()->status)->toBe(VersionStatus::Indexed)
        ->and($this->search->documents($generation->name))->toHaveCount(5)
        ->and($this->search->calls('inference'))->not->toBeEmpty();
});

it('fails before writing anything when there is no write target', function (): void {
    DocumentModel::factory()->published()->withChunks(2)->create();

    $run = Flows::run(IngestDocumentsFlow::SLUG, ['initial' => true]);

    expect($run->refresh()->status)->toBe(RunStatus::Failed)
        ->and($run->error['message'])->toContain('almanac:index:create')
        ->and($this->search->calls('bulk'))->toBe([]);
});

it('fails when the inference endpoint never answers, writing nothing', function (): void {
    ingestGeneration();
    config()->set('almanac.warm.attempts', 1);
    $this->search->withEndpoint('almanac-elser', false);
    DocumentModel::factory()->published()->withChunks(2)->create();

    $run = Flows::run(IngestDocumentsFlow::SLUG, ['initial' => true]);

    expect($run->refresh()->status)->toBe(RunStatus::Failed)
        ->and($run->error['message'])->toContain('[almanac-elser] did not answer after 1 attempts')
        ->and($this->search->calls('bulk'))->toBe([]);
});

it('warms nothing and writes nothing when there are no candidates', function (): void {
    ingestGeneration();

    $run = Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG, ['initial' => true]));

    expect(app(Impex::class)->result($run))->toMatchArray(['documents' => 0, 'batch_id' => null])
        ->and($this->search->calls('inference'))->toBe([]);
});

it('reconciles only the named documents', function (): void {
    ingestGeneration();
    $named = DocumentModel::factory()->published()->withChunks(2)->create();
    DocumentModel::factory()->published()->withChunks(2)->create();

    $run = Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG, ['documents' => [$named->slug]]));

    expect(app(Impex::class)->result($run))->toMatchArray(['documents' => 1, 'chunks_written' => 2]);
});

it('takes the window from the last completed run that did not stand aside, less the overlap', function (): void {
    ingestGeneration();
    $this->travelTo('2026-12-18 09:00');
    Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG, ['initial' => true]));
    $this->travelTo('2026-12-18 10:00');
    $skipped = olderRun(IngestDocumentsFlow::SLUG, RunStatus::Completed);
    $skipped->forceFill(['result' => ['value' => ['skipped' => true]], 'started_at' => Carbon::now()])->save();
    $this->travelTo('2026-12-18 11:00');

    $old = DocumentModel::factory()->published()->withChunks(1)->create();
    $changed = DocumentModel::factory()->published()->withChunks(1)->create();
    DocumentModel::query()->whereKey($old->id)->update(['updated_at' => '2026-12-18 08:00']);
    DocumentModel::query()->whereKey($changed->id)->update(['updated_at' => '2026-12-18 08:55']);

    expect(app(ImportWindow::class)->since(IngestDocumentsFlow::SLUG)?->toDateTimeString())->toBe('2026-12-18 08:50:00')
        ->and(app(ImportWindow::class)->since(IngestDocumentsFlow::SLUG, '2026-01-01T00:00:00Z')?->toDateTimeString())->toBe('2026-01-01 00:00:00')
        ->and(app(ImportWindow::class)->since(IngestDocumentsFlow::SLUG, initial: true))->toBeNull();

    $run = Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG));

    expect(app(Impex::class)->result($run))->toMatchArray(['documents' => 1, 'since' => '2026-12-18T08:50:00+00:00'])
        ->and($changed->currentVersion()->status)->toBe(VersionStatus::Indexed)
        ->and($old->currentVersion()->status)->toBe(VersionStatus::Chunked);
});

it('stands aside from an older run that is still going', function (RunStatus $status): void {
    ingestGeneration();
    olderRun(IngestDocumentsFlow::SLUG, $status);
    DocumentModel::factory()->published()->withChunks(1)->create();

    $run = Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG));

    expect(app(Impex::class)->result($run))->toMatchArray(['skipped' => true, 'documents' => 0])
        ->and($this->search->calls('bulk'))->toBe([]);
})->with([RunStatus::Running, RunStatus::Waiting, RunStatus::Pending]);

it('ignores a pending run older than overlap.pending_minutes', function (): void {
    ingestGeneration();
    olderRun(IngestDocumentsFlow::SLUG, RunStatus::Pending, Carbon::now()->subHours(2));

    $run = Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG));

    expect(app(Impex::class)->result($run))->not->toHaveKey('skipped');
});

it('waits for an older run when initial, then runs beside it after max_waits with a warning', function (): void {
    ingestGeneration();
    config()->set('almanac.overlap.max_waits', 1);
    olderRun(IngestDocumentsFlow::SLUG, RunStatus::Running);

    $run = Flows::assertWaiting(app(Impex::class)->run(IngestDocumentsFlow::SLUG, [null, null, true]));
    Flows::travelTo(Carbon::now()->addMinutes(6));

    expect(app(Impex::class)->result(Flows::assertCompleted($run)))->not->toHaveKey('skipped');
});

it('sweeps as an initial ingest', function (): void {
    ingestGeneration();
    $document = DocumentModel::factory()->published()->withChunks(2)->create(['updated_at' => '2020-01-01']);

    $run = Flows::assertCompleted(Flows::run(SweepDocumentsFlow::SLUG));

    expect(app(Impex::class)->result($run))->toMatchArray(['documents' => 1, 'chunks_written' => 2])
        ->and($document->currentVersion()->status)->toBe(VersionStatus::Indexed);
});

it('picks up, in a window, a document whose expiry fell between a day before the window and the end of yesterday', function (): void {
    ingestGeneration();
    $this->travelTo('2026-12-18 11:00');
    $expired = DocumentModel::factory()->published()->withChunks(1, VersionStatus::Indexed)->create(['expires_at' => '2026-12-17 12:00']);
    DocumentModel::query()->whereKey($expired->id)->update(['updated_at' => '2026-12-01 08:00']);

    $run = Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG, ['since' => '2026-12-18T09:00:00Z']));

    expect(app(Impex::class)->result($run))->toMatchArray(['documents' => 1, 'removed' => 1]);
});

it('picks up, in a window, a document whose current version is pending or failed', function (): void {
    ingestGeneration();
    Tarmac::fakeParser(ingestParsed());
    $this->travelTo('2026-12-18 11:00');
    $pending = ingestDiskDocument();
    $failed = DocumentModel::factory()->published()->withChunks(1, VersionStatus::Failed)->create();
    DocumentModel::query()->whereKey([$pending->id, $failed->id])->update(['updated_at' => '2026-12-01 08:00']);

    $run = Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG, ['since' => '2026-12-18T09:00:00Z']));

    expect(app(Impex::class)->result($run)['documents'])->toBe(2)
        ->and($pending->currentVersion()->status)->toBe(VersionStatus::Indexed);
});

it('leaves out of a window an unchanged document and one that expired before the lookback', function (): void {
    ingestGeneration();
    $this->travelTo('2026-12-18 11:00');
    $unchanged = DocumentModel::factory()->published()->withChunks(1)->create();
    $longExpired = DocumentModel::factory()->published()->withChunks(1, VersionStatus::Indexed)->create(['expires_at' => '2026-12-16 12:00']);
    DocumentModel::query()->whereKey([$unchanged->id, $longExpired->id])->update(['updated_at' => '2026-12-01 08:00']);

    $run = Flows::assertCompleted(Flows::run(IngestDocumentsFlow::SLUG, ['since' => '2026-12-18T09:00:00Z']));

    expect(app(Impex::class)->result($run)['documents'])->toBe(0)
        ->and($unchanged->currentVersion()->status)->toBe(VersionStatus::Chunked);
});
