<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Actions\CreateGenerationAction;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('registers a document, then updates the same one by slug', function (): void {
    $this->actingAs(admin());
    $document = ['collection' => 'manuals', 'slug' => 'door-closer', 'title' => 'Door closer guide', 'source_type' => 'url', 'source_url' => 'https://docs.example.com/door.pdf'];

    $this->postJson(route('almanac.documents.store'), $document)
        ->assertCreated()
        ->assertJsonPath('data.document', 'door-closer')
        ->assertJsonPath('data.status', 'published');

    $this->postJson(route('almanac.documents.store'), [...$document, 'title' => 'Door closer manual'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Door closer manual');

    expect(DocumentModel::query()->count())->toBe(1);
});

it('lists, shows, updates, withdraws and deletes a document by id or slug', function (): void {
    $this->actingAs(admin());
    $document = DocumentModel::factory()->published()->withChunks(2)->create(['slug' => 'valve']);

    $this->getJson(route('almanac.documents.index', ['status' => 'published']))
        ->assertOk()
        ->assertJsonPath('data.0.document', 'valve')
        ->assertJsonPath('meta.total', 1);

    $this->getJson(route('almanac.documents.show', ['document' => 'valve']))->assertOk()->assertJsonPath('data.id', $document->uuid);
    $this->getJson(route('almanac.documents.versions', ['document' => $document->uuid]))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson(route('almanac.documents.chunks', ['document' => 'valve']))->assertOk()->assertJsonCount(2, 'data');

    $this->patchJson(route('almanac.documents.update', ['document' => 'valve']), ['title' => 'Valve guide'])->assertOk()->assertJsonPath('data.title', 'Valve guide');
    $this->postJson(route('almanac.documents.withdraw', ['document' => 'valve']))->assertOk()->assertJsonPath('data.status', 'withdrawn');
    $this->deleteJson(route('almanac.documents.destroy', ['document' => 'valve']))->assertNoContent();

    expect($document->refresh()->trashed())->toBeTrue();

    $this->getJson(route('almanac.documents.show', ['document' => 'valve']))->assertNotFound();
});

it('purges a deleted document', function (): void {
    $this->actingAs(admin());
    $document = DocumentModel::factory()->published()->create(['slug' => 'valve']);
    $document->delete();

    $this->deleteJson(route('almanac.documents.purge', ['document' => $document->uuid]))->assertNoContent();

    expect(DocumentModel::withTrashed()->count())->toBe(0);
});

it('lists only the published documents a searcher may read, and hides the rest as not found', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
    DocumentModel::factory()->published()->create(['slug' => 'open']);
    DocumentModel::factory()->published()->internal()->create(['slug' => 'staff-only']);
    DocumentModel::factory()->create(['slug' => 'draft']);

    $this->getJson(route('almanac.documents.index'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.document', 'open');
    $this->getJson(route('almanac.documents.show', ['document' => 'staff-only']))->assertNotFound()->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'does not exist, or you cannot read it'));
    $this->getJson(route('almanac.documents.chunks', ['document' => 'staff-only']))->assertNotFound();
});

it('refuses writes without manage, and purge without purge', function (): void {
    $permissions = FakePermissions::install();
    $this->actingAs(member(permissions: $permissions));
    DocumentModel::factory()->published()->create(['slug' => 'open']);

    $this->postJson(route('almanac.documents.store'), [])->assertForbidden();
    $this->patchJson(route('almanac.documents.update', ['document' => 'open']), ['title' => 'x'])->assertForbidden();
    $this->postJson(route('almanac.documents.withdraw', ['document' => 'open']))->assertForbidden();
    $this->deleteJson(route('almanac.documents.destroy', ['document' => 'open']))->assertForbidden();
    $this->deleteJson(route('almanac.documents.purge', ['document' => 'open']))->assertForbidden();
    $this->getJson(route('almanac.documents.index'))->assertOk();
});

it('refuses a guest and validates input', function (): void {
    $this->getJson(route('almanac.documents.index'))->assertUnauthorized();

    $this->actingAs(admin());

    $this->postJson(route('almanac.documents.store'), ['collection' => 'nowhere'])->assertUnprocessable()->assertJsonValidationErrors(['collection', 'slug', 'title', 'source_type']);
    $this->getJson(route('almanac.documents.index', ['status' => 'lost']))->assertUnprocessable()->assertJsonValidationErrors(['status']);
});

it('ingests a document now through the ingest batch item', function (): void {
    $this->actingAs(admin());
    app(CreateGenerationAction::class)->execute(null, true);
    $document = DocumentModel::factory()->published()->withChunks(2)->create(['slug' => 'valve']);

    $this->postJson(route('almanac.documents.ingest', ['document' => 'valve']))
        ->assertAccepted()
        ->assertJsonPath('id', $document->uuid)
        ->assertJsonPath('document', 'valve')
        ->assertJsonPath('outcome', 'written');

    $this->postJson(route('almanac.documents.ingest', ['document' => 'valve']), ['reparse' => 'maybe'])->assertUnprocessable()->assertJsonValidationErrors(['reparse']);

    $this->actingAs(member(permissions: FakePermissions::install()));
    $this->postJson(route('almanac.documents.ingest', ['document' => 'valve']))->assertForbidden();
});
