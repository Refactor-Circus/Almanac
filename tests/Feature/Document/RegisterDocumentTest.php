<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Actions\UpdateDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Data\UpdateDocumentData;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentRegisteredActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentRegisteringActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;

/**
 * @param  array<string, mixed>  $overrides
 */
function registerDocument(array $overrides = []): DocumentModel
{
    return app(RegisterDocumentAction::class)->execute(RegisterDocumentData::from([
        'collection' => 'manuals',
        'slug' => 'install-guide',
        'title' => 'Install guide',
        'source_type' => 'url',
        'source_url' => 'https://docs.example.com/install.pdf',
        ...$overrides,
    ]));
}

it('creates a document with a pending version and fires its event pair', function (): void {
    Event::fake([DocumentRegisteringActionEvent::class, DocumentRegisteredActionEvent::class]);

    $document = registerDocument([
        'owners' => [['type' => 'manufacturer', 'key' => 'Acme']],
        'terms' => ['type' => ['manual'], 'topic' => ['install', 'install', ' ']],
        'source_updated_at' => '2026-12-01T00:00:00Z',
    ]);

    expect($document->language)->toBe('en')
        ->and($document->visibility)->toBe(DocumentVisibility::Public)
        ->and($document->version_key)->toBe('stamp:2026-12-01T00:00:00Z')
        ->and($document->ownerLabels())->toBe(['manufacturer' => ['Acme']])
        ->and($document->termValues())->toEqualCanonicalizing(['type' => ['manual'], 'topic' => ['install']])
        ->and($document->currentVersion()?->status)->toBe(VersionStatus::Pending);

    Event::assertDispatched(DocumentRegisteringActionEvent::class);
    Event::assertDispatched(DocumentRegisteredActionEvent::class);
});

it('keys a readable disk file by its sha256', function (): void {
    Storage::fake('library')->put('guides/install.pdf', 'PDF bytes');

    $document = registerDocument(['source_type' => 'disk', 'source_url' => null, 'source_disk' => 'library', 'source_path' => 'guides/install.pdf']);

    expect($document->version_key)->toBe('sha256:'.hash('sha256', 'PDF bytes'));
});

it('finds the document again by external id and supersedes the older pending version', function (): void {
    $first = registerDocument(['external_source' => 'cms', 'external_id' => '42', 'version' => 'v1']);
    $second = registerDocument(['external_source' => 'cms', 'external_id' => '42', 'slug' => 'renamed', 'version' => 'v2']);

    expect($second->id)->toBe($first->id)
        ->and($second->slug)->toBe('renamed')
        ->and(DocumentVersionModel::query()->where('document_id', $first->id)->pluck('status', 'version_key')->map->value->all())
        ->toBe(['v1' => 'superseded', 'v2' => 'pending']);
});

it('creates no version when only metadata changes', function (): void {
    registerDocument(['version' => 'v1']);
    $document = registerDocument(['version' => 'v1', 'title' => 'New title']);

    expect($document->title)->toBe('New title')
        ->and(DocumentVersionModel::query()->count())->toBe(1);
});

it('keeps owners and terms that were not sent', function (): void {
    registerDocument(['owners' => [['type' => 'manufacturer', 'key' => 'Acme']]]);
    $document = registerDocument(['title' => 'Again']);

    expect($document->ownerLabels())->toBe(['manufacturer' => ['Acme']]);
});

it('refuses owner types, taxonomies and visibilities the collection does not carry', function (array $overrides, string $field): void {
    expect(fn () => registerDocument($overrides))->toThrow(
        fn (ValidationException $exception) => expect($exception->errors())->toHaveKey($field),
    );
})->with([
    'owner type' => [['collection' => 'policies', 'owners' => [['type' => 'manufacturer', 'key' => 'Acme']]], 'owners.0.type'],
    'taxonomy' => [['collection' => 'policies', 'terms' => ['type' => ['manual']]], 'terms.type'],
    'visibility' => [['collection' => 'notes', 'visibility' => 'restricted'], 'visibility'],
    'unknown collection' => [['collection' => 'nope'], 'collection'],
    'plain http source' => [['source_url' => 'http://docs.example.com/a.pdf'], 'source_url'],
]);

it('updates only the metadata that was sent and touches the document', function (): void {
    $document = registerDocument(['version' => 'v1', 'description' => 'Kept']);
    $before = $document->updated_at;
    $this->travel(5)->minutes();

    $updated = app(UpdateDocumentAction::class)->execute($document, UpdateDocumentData::from([
        'title' => 'Renamed',
        'terms' => ['topic' => ['wiring']],
    ]));

    expect($updated->title)->toBe('Renamed')
        ->and($updated->description)->toBe('Kept')
        ->and($updated->termValues())->toBe(['topic' => ['wiring']])
        ->and($updated->updated_at->isAfter($before))->toBeTrue()
        ->and(DocumentVersionModel::query()->count())->toBe(1);
});
