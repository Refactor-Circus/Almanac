<?php

declare(strict_types=1);

require_once __DIR__.'/Helpers.php';

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Exceptions\PipelineChangedException;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Ingest\Flows\BackfillGenerationFlow;
use RefactorCircus\Impex\Domains\Run\Enums\RunStatus;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Impex\Impex;
use RefactorCircus\Impex\Testing\Flows;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Facades\Tarmac;

beforeEach(function (): void {
    config()->set('queue.default', 'sync');
    $this->live = ingestGeneration();
    $this->building = IndexGenerationModel::factory()->create();
    $this->search->createIndex($this->building->name, []);
});

it('fills a building generation from the stored chunks only, listing documents without chunks', function (): void {
    DocumentModel::factory()->published()->withChunks(3, VersionStatus::Indexed)->create();
    $unchunked = DocumentModel::factory()->published()->create();
    DocumentModel::factory()->published()->withChunks(2)->create(['status' => DocumentStatus::Withdrawn]);

    $run = Flows::assertCompleted(Flows::run(BackfillGenerationFlow::SLUG, [$this->building->uuid]));

    expect(app(Impex::class)->result($run))->toMatchArray([
        'generation' => $this->building->name,
        'documents' => 2,
        'chunks_written' => 3,
        'unchunked' => [$unchunked->slug],
        'failed' => 0,
    ])->and($this->search->documents($this->building->name))->toHaveCount(3)
        ->and($this->search->documents($this->live->name))->toBe([])
        ->and(ParseModel::query()->count())->toBe(0);
});

it('re-chunks every version from its stored parse first when asked', function (): void {
    /** The ingest writes to the building generation too, so the re-chunked chunks come out unchanged. */
    Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();
    Flows::assertCompleted(app(Impex::class)->run('almanac:ingest', [null, null, true]));
    $document->currentVersion()->forceFill(['chunker_hash' => 'stale'])->save();

    $run = Flows::assertCompleted(Flows::run(BackfillGenerationFlow::SLUG, [$this->building->uuid, true]));

    expect(app(Impex::class)->result($run))->toMatchArray(['rechunked' => 1, 'chunks_written' => 0, 'chunks_unchanged' => 2])
        ->and($document->currentVersion()->chunker_hash)->not->toBe('stale')
        ->and(ParseModel::query()->count())->toBe(1);
});

it('refuses a generation that is not building, or was built with another pipeline', function (): void {
    expect(fn () => BackfillGenerationFlow::check($this->live->uuid))->toThrow(ValidationException::class, 'only a building generation');

    $this->building->forceFill(['pipeline_hash' => 'other'])->save();

    expect(fn () => BackfillGenerationFlow::check($this->building->name))->toThrow(PipelineChangedException::class);
});

it('starts the backfill from the command', function (): void {
    DocumentModel::factory()->published()->withChunks(2)->create();

    $this->artisan('almanac:index:backfill', ['generation' => $this->building->name])
        ->expectsOutputToContain("Backfilling [{$this->building->name}]")
        ->assertSuccessful();

    expect(RunModel::query()->where('flow', BackfillGenerationFlow::SLUG)->sole()->status)->toBe(RunStatus::Completed)
        ->and($this->search->documents($this->building->name))->toHaveCount(2);

    $this->artisan('almanac:index:backfill', ['generation' => $this->live->name])
        ->expectsOutputToContain('only a building generation')
        ->assertFailed();
});
