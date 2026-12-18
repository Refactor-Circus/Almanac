<?php

declare(strict_types=1);

require_once __DIR__.'/Helpers.php';

use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Actions\WithdrawDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\HostResolver;
use RefactorCircus\Almanac\Domains\Ingest\Flows\IndexDocumentFlow;
use RefactorCircus\Almanac\Domains\Ingest\Listeners\SignalIndexRunOnParseSettled;
use RefactorCircus\Impex\Domains\Run\Enums\RunStatus;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Impex\Impex;
use RefactorCircus\Impex\Testing\Flows;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettledActionEvent;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;
use RefactorCircus\Tarmac\Facades\Tarmac;

beforeEach(function (): void {
    config()->set('queue.default', 'sync');
    $this->generation = ingestGeneration();
});

/**
 * Run inline with Impex's runSync (Flows::run): a run that parks on the
 * `parsed` signal comes back waiting, and resumes once the signal arrives
 * or its timeout fires.
 */
function indexDocument(DocumentModel $document, bool $reparse = false, ?string $versionKey = null): RunModel
{
    return Flows::run(IndexDocumentFlow::SLUG, [$document->uuid, $versionKey ?? (string) $document->version_key, $reparse]);
}

it('adopts, parses, chunks, warms, writes and marks a disk document indexed', function (): void {
    $fake = Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();

    $run = Flows::assertCompleted(indexDocument($document));
    $version = $document->currentVersion();

    expect(app(Impex::class)->result($run))->toMatchArray(['status' => 'indexed', 'chunks_written' => 2])
        ->and($version->status)->toBe(VersionStatus::Indexed)
        ->and($version->tarmac_document_uuid)->not->toBeNull()
        ->and($version->tarmac_parse_uuid)->not->toBeNull()
        ->and($version->index_run_id)->toBe($run->id)
        ->and($version->chunk_count)->toBe(2)
        ->and($version->chunks_written)->toBe(2)
        ->and($version->chunks->pluck('section_path')->all())->toBe([['Installation', 'Mounting'], ['Installation', 'Adjusting']])
        ->and($version->chunks->first()->blocks[0]['ref'])->toBe('p1-b3')
        ->and($this->search->documents($this->generation->name))->toHaveCount(2)
        ->and($this->search->calls('inference'))->not->toBeEmpty();

    $fake->assertParsed();
});

it('stands down when the version was superseded', function (): void {
    Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();
    $stale = (string) $document->version_key;
    app(RegisterDocumentAction::class)->execute(RegisterDocumentData::from([
        'collection' => 'manuals', 'slug' => 'door-closer', 'title' => 'Door closer guide', 'source_type' => 'disk',
        'source_disk' => 'library', 'source_path' => 'door-closer.pdf', 'version' => 'stamp:newer',
    ]));

    $run = indexDocument($document, versionKey: $stale);

    expect(app(Impex::class)->result(Flows::assertCompleted($run))['status'])->toBe('superseded')
        ->and($this->search->calls('bulk'))->toBe([])
        ->and(ParseModel::query()->count())->toBe(0);
});

it('stands down and removes the chunks of a document that is no longer published', function (): void {
    Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();
    $this->search->bulk([['index' => ['_index' => $this->generation->name, '_id' => 'old']], ['document' => $document->uuid]]);
    app(WithdrawDocumentAction::class)->execute($document);

    $run = indexDocument($document->refresh());

    expect(app(Impex::class)->result(Flows::assertCompleted($run))['status'])->toBe('removed')
        ->and($this->search->documents($this->generation->name))->toBe([]);
});

it('marks a refused fetch unparseable, keeps the indexed chunks and completes the run', function (): void {
    app()->instance(HostResolver::class, new class implements HostResolver
    {
        public function resolve(string $host): array
        {
            return ['10.0.0.7'];
        }
    });
    Tarmac::fakeParser(ingestParsed());
    $document = DocumentModel::factory()->published()->fromUrl('https://docs.example.com/guide.pdf')->withChunks(2, VersionStatus::Indexed)->create();
    app(ChunkWriter::class)->write($document->refresh(), $document->currentVersion());
    $document = app(RegisterDocumentAction::class)->execute(RegisterDocumentData::from([
        'collection' => 'manuals', 'slug' => $document->slug, 'title' => $document->title, 'source_type' => 'url',
        'source_url' => 'https://docs.example.com/guide.pdf', 'version' => 'stamp:new',
    ]));

    $run = Flows::assertCompleted(indexDocument($document));
    $version = $document->currentVersion();

    expect(app(Impex::class)->result($run)['status'])->toBe('unparseable')
        ->and($version->status)->toBe(VersionStatus::Unparseable)
        ->and($version->failure)->toContain('non-public address [10.0.0.7]')
        ->and($this->search->documents($this->generation->name))->toHaveCount(2);
});

it('marks a parse that failed unparseable', function (): void {
    Tarmac::fakeParser(fn () => throw new RuntimeException('The scan is blank.'));
    $document = ingestDiskDocument();

    $run = Flows::assertCompleted(indexDocument($document));

    expect(app(Impex::class)->result($run)['status'])->toBe('unparseable')
        ->and($document->currentVersion()->status)->toBe(VersionStatus::Unparseable)
        ->and($this->search->calls('bulk'))->toBe([]);
});

it('parks on the parsed signal under runSync while Tarmac works in the background, then resumes once', function (): void {
    config()->set('tarmac.flows.sync', false);
    config()->set('tarmac.limits.poll_seconds', 60);
    Tarmac::fakeParser(ingestParsed(), polls: 1);
    $document = ingestDiskDocument();

    $run = Flows::assertWaiting(indexDocument($document));
    expect($document->currentVersion()->status)->toBe(VersionStatus::Parsing)
        ->and($this->search->calls('bulk'))->toBe([]);

    Flows::travelTo(Carbon::now()->addMinutes(2));

    expect(Flows::assertCompleted($run)->status)->toBe(RunStatus::Completed)
        ->and($document->currentVersion()->status)->toBe(VersionStatus::Indexed)
        ->and($this->search->calls('bulk'))->toHaveCount(1)
        ->and($this->search->documents($this->generation->name))->toHaveCount(2);
});

it('fails the version when the parse does not settle within the parse wait', function (): void {
    config()->set('tarmac.flows.sync', false);
    config()->set('tarmac.limits.poll_seconds', 3600);
    config()->set('tarmac.limits.poll_attempts', 1000);
    config()->set('almanac.ingest.parse_wait', 600);
    Tarmac::fakeParser(ingestParsed(), polls: 1000);
    $document = ingestDiskDocument();

    $run = Flows::assertWaiting(indexDocument($document));
    Flows::travelTo(Carbon::now()->addMinutes(11));

    expect(app(Impex::class)->result(Flows::assertCompleted($run))['status'])->toBe('failed')
        ->and($document->currentVersion()->status)->toBe(VersionStatus::Failed)
        ->and($document->currentVersion()->failure)->toContain('within 600 seconds');
});

it('signals the run that waits on a parse once the parse settles, and only then', function (): void {
    Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();
    Flows::assertCompleted(indexDocument($document));
    $version = $document->currentVersion();
    $waiting = RunModel::query()->forceCreate(['flow' => IndexDocumentFlow::SLUG, 'flow_class' => IndexDocumentFlow::class, 'status' => RunStatus::Waiting, 'trigger' => 'code', 'input' => ['value' => []]]);
    $version->forceFill(['index_run_id' => $waiting->id])->save();
    $parse = ParseModel::query()->where('uuid', $version->tarmac_parse_uuid)->firstOrFail();
    $listener = app(SignalIndexRunOnParseSettled::class);

    $listener->handle(new ParseSettledActionEvent($parse->forceFill(['status' => 'running'])));
    expect($waiting->signals()->count())->toBe(0);

    $listener->handle(new ParseSettledActionEvent($parse->forceFill(['status' => 'completed'])));
    expect($waiting->signals()->first()?->payload)->toBe(['value' => ['status' => 'completed']]);
});

it('re-chunks from the stored parse without parsing again', function (): void {
    Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();
    Flows::assertCompleted(indexDocument($document));
    $document->currentVersion()->forceFill(['chunker_hash' => 'stale'])->save();

    $run = Flows::assertCompleted(indexDocument($document));

    expect(app(Impex::class)->result($run)['status'])->toBe('indexed')
        ->and(ParseModel::query()->count())->toBe(1)
        ->and($document->currentVersion()->chunker_hash)->not->toBe('stale');
});

it('re-parses when asked', function (): void {
    Tarmac::fakeParser(ingestParsed());
    $document = ingestDiskDocument();
    Flows::assertCompleted(indexDocument($document));

    Flows::assertCompleted(indexDocument($document, true));

    expect(ParseModel::query()->count())->toBe(2);
});
