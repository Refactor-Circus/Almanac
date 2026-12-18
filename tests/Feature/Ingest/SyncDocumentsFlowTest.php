<?php

declare(strict_types=1);

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\DocumentSource;
use RefactorCircus\Almanac\Domains\Ingest\Flows\SyncDocumentsFlow;
use RefactorCircus\Almanac\Domains\Ingest\Support\SourceChunk;
use RefactorCircus\Impex\Impex;
use RefactorCircus\Impex\Testing\Flows;

/**
 * A source of three manuals over two pages, which says `gone-1` is gone.
 */
final class FakeManualSource implements DocumentSource
{
    /** @var list<CarbonInterface|null> */
    public static array $since = [];

    public function chunk(?string $cursor, int $size, ?CarbonInterface $since): SourceChunk
    {
        self::$since[] = $since;
        $documents = array_map(fn (int $n): RegisterDocumentData => RegisterDocumentData::from([
            'collection' => 'manuals',
            'slug' => "manual-{$n}",
            'title' => "Manual {$n}",
            'source_type' => 'disk',
            'source_disk' => 'library',
            'source_path' => "manual-{$n}.pdf",
            'external_source' => 'erp',
            'external_id' => "erp-{$n}",
        ]), $cursor === null ? [1, 2] : [3]);

        return $cursor === null
            ? SourceChunk::of($documents, 'page-2', externalSource: 'erp')
            : SourceChunk::last($documents, ['gone-1'], 'erp');
    }
}

beforeEach(function (): void {
    config()->set('queue.default', 'sync');
    config()->set('almanac.sources', [FakeManualSource::class]);
    FakeManualSource::$since = [];

    foreach ([1, 2, 3] as $n) {
        Storage::disk('library')->put("manual-{$n}.pdf", '%PDF');
    }
});

it('registers every document a source lists and withdraws the ones it says are gone', function (): void {
    $gone = DocumentModel::factory()->published()->create(['external_source' => 'erp', 'external_id' => 'gone-1']);

    $run = Flows::assertCompleted(Flows::run(SyncDocumentsFlow::SLUG, ['since' => '2026-12-01T00:00:00Z']));

    expect(app(Impex::class)->result($run))->toMatchArray(['sources' => 1, 'registered' => 3, 'withdrawn' => 1, 'failed' => 0])
        ->and(DocumentModel::query()->where('external_source', 'erp')->where('status', DocumentStatus::Published->value)->pluck('slug')->sort()->values()->all())->toBe(['manual-1', 'manual-2', 'manual-3'])
        ->and($gone->refresh()->status)->toBe(DocumentStatus::Withdrawn)
        ->and(FakeManualSource::$since[0]?->toIso8601String())->toBe('2026-12-01T00:00:00+00:00');
});

it('is idempotent on a second sync', function (): void {
    Flows::assertCompleted(Flows::run(SyncDocumentsFlow::SLUG));
    Flows::assertCompleted(Flows::run(SyncDocumentsFlow::SLUG));

    expect(DocumentModel::query()->count())->toBe(3);
});
