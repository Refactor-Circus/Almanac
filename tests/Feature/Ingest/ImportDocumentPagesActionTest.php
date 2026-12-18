<?php

declare(strict_types=1);

require_once __DIR__.'/Helpers.php';

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Ingest\Actions\ImportDocumentPagesAction;
use RefactorCircus\Almanac\Domains\Ingest\Actions\ReconcileDocumentAction;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\Redactor;
use RefactorCircus\Almanac\Domains\Ingest\Data\ImportDocumentPagesData;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

it('chunks pages of Markdown into a new version without Tarmac, ready for the next ingest to write', function (): void {
    $generation = ingestGeneration();
    $document = DocumentModel::factory()->published()->create(['collection' => 'policies']);

    $version = app(ImportDocumentPagesAction::class)->execute($document, ImportDocumentPagesData::from([
        'version_key' => 'stamp:2026-12',
        'pages' => [1 => "# Leave\n\n## Annual\n\nTake it.", 2 => "## Sick\n\nRest."],
    ]));

    expect($version->status)->toBe(VersionStatus::Chunked)
        ->and($version->parser)->toBe('imported')
        ->and($version->chunker)->toBe('markdown')
        ->and($version->chunks->pluck('section_path')->all())->toBe([['Leave', 'Annual'], ['Leave', 'Sick']])
        ->and($version->chunks->pluck('page_start')->all())->toBe([1, 2])
        ->and($document->refresh()->version_key)->toBe('stamp:2026-12')
        ->and(ParseModel::query()->count())->toBe(0);

    expect(app(ReconcileDocumentAction::class)->execute(['document' => $document->uuid])['outcome'])->toBe('written')
        ->and($this->search->documents($generation->name))->toHaveCount(2);
});

it('re-imports the same version key in place', function (): void {
    $document = DocumentModel::factory()->published()->create();
    $import = fn (string $text) => app(ImportDocumentPagesAction::class)->execute($document, ImportDocumentPagesData::from(['version_key' => 'v1', 'pages' => [1 => $text]]));

    $first = $import('First.');
    $second = $import('Second.');

    expect($second->id)->toBe($first->id)
        ->and($second->chunks->pluck('content')->all())->toBe(['Second.']);
});

it('refuses pages not keyed by 1-based page numbers', function (): void {
    expect(fn () => ImportDocumentPagesData::from(['version_key' => 'v1', 'pages' => [0 => 'zero']]))
        ->toThrow(ValidationException::class, '1-based');
});

it('redacts chunk content in a collection that redacts', function (): void {
    config()->set('almanac.collections.policies.redact', true);
    app()->instance(Redactor::class, new class implements Redactor
    {
        public function redact(string $text): string
        {
            return str_replace('555-0100', '[phone]', $text);
        }
    });
    $document = DocumentModel::factory()->published()->create(['collection' => 'policies']);

    $version = app(ImportDocumentPagesAction::class)->execute($document, ImportDocumentPagesData::from(['version_key' => 'v1', 'pages' => [1 => 'Call 555-0100.']]));

    expect($version->chunks->sole()->content)->toBe('Call [phone].');
});
