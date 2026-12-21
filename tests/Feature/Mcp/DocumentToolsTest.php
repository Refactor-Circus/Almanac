<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Document\Mcp\Tools\DeleteDocumentTool;
use RefactorCircus\Almanac\Domains\Document\Mcp\Tools\IngestDocumentTool;
use RefactorCircus\Almanac\Domains\Document\Mcp\Tools\ListDocumentsTool;
use RefactorCircus\Almanac\Domains\Document\Mcp\Tools\RegisterDocumentTool;
use RefactorCircus\Almanac\Domains\Document\Mcp\Tools\ShowDocumentTool;
use RefactorCircus\Almanac\Domains\Document\Mcp\Tools\WithdrawDocumentTool;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Actions\CreateGenerationAction;
use RefactorCircus\Almanac\Tests\Support\Mcp;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('registers, shows, lists, ingests, withdraws and deletes a document, each answer in its schema', function (): void {
    $this->actingAs(admin());
    app(CreateGenerationAction::class)->execute(null, true);

    $registered = Mcp::structured(Mcp::call(RegisterDocumentTool::class, [
        'collection' => 'manuals', 'slug' => 'door-closer', 'title' => 'Door closer guide',
        'source_type' => 'url', 'source_url' => 'https://docs.example.com/door.pdf',
    ])->assertOk());

    expect($registered['created'])->toBeTrue()
        ->and($registered['data']['document'])->toBe('door-closer')
        ->and(Mcp::structured(Mcp::call(ShowDocumentTool::class, ['document' => 'door-closer'])->assertOk())['data']['id'])->toBe($registered['data']['id'])
        ->and(Mcp::structured(Mcp::call(ListDocumentsTool::class)->assertOk())['data'])->toHaveCount(1);

    $ingested = Mcp::structured(Mcp::call(IngestDocumentTool::class, ['document' => $registered['data']['id']])->assertOk());

    expect($ingested)->toMatchArray(['document' => 'door-closer', 'outcome' => 'started'])
        ->and(Mcp::structured(Mcp::call(WithdrawDocumentTool::class, ['document' => 'door-closer'])->assertOk())['data']['status'])->toBe('withdrawn')
        ->and(Mcp::structured(Mcp::call(DeleteDocumentTool::class, ['document' => 'door-closer'])->assertOk()))->toBe(['deleted' => true, 'document' => 'door-closer', 'collection' => 'manuals'])
        ->and(DocumentModel::query()->count())->toBe(0);
});

it('hides a document the caller cannot read as not found, and refuses writes without manage', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
    DocumentModel::factory()->published()->internal()->create(['slug' => 'staff-only']);
    DocumentModel::factory()->published()->create(['slug' => 'open']);

    Mcp::call(ShowDocumentTool::class, ['document' => 'staff-only'])
        ->assertHasErrors(['The document [staff-only] does not exist, or you cannot read it. Search the library to find the documents you can read.']);
    Mcp::call(WithdrawDocumentTool::class, ['document' => 'staff-only'])->assertHasErrors(['does not exist, or you cannot read it']);

    Mcp::call(WithdrawDocumentTool::class, ['document' => 'open'])->assertHasErrors(['Unauthorized.']);
    Mcp::call(DeleteDocumentTool::class, ['document' => 'open'])->assertHasErrors(['Unauthorized.']);
    Mcp::call(IngestDocumentTool::class, ['document' => 'open'])->assertHasErrors(['Unauthorized.']);
    Mcp::call(RegisterDocumentTool::class, ['collection' => 'manuals', 'slug' => 'x', 'title' => 'X', 'source_type' => 'inline'])->assertHasErrors(['Unauthorized.']);

    expect(Mcp::structured(Mcp::call(ListDocumentsTool::class)->assertOk())['data'])->toHaveCount(1);
});
