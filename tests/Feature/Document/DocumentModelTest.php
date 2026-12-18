<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Document\Actions\DeleteDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Actions\WithdrawDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentOwnerModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentTermModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Library\Contracts\PublicationRule;

it('scopes published documents by status, effect and expiry', function (): void {
    $live = DocumentModel::factory()->published()->create();
    DocumentModel::factory()->create();
    DocumentModel::factory()->published()->expired()->create();
    DocumentModel::factory()->published()->create(['effective_at' => Carbon::now()->addDay()]);
    DocumentModel::factory()->published()->create()->delete();
    $today = DocumentModel::factory()->published()->create(['expires_at' => Carbon::today()]);

    expect(DocumentModel::query()->published()->pluck('id')->all())->toEqualCanonicalizing([$live->id, $today->id]);
});

it('finds documents that expired in a window', function (): void {
    $expired = DocumentModel::factory()->published()->create(['expires_at' => Carbon::now()->subDays(2)]);
    DocumentModel::factory()->published()->create(['expires_at' => Carbon::now()->subDays(20)]);

    expect(DocumentModel::query()->expiredBetween(Carbon::now()->subDays(3), Carbon::now())->pluck('id')->all())->toBe([$expired->id]);
});

it('publishes by the configured rule: published, allowed type and MIME, loaded relations', function (): void {
    config()->set('almanac.collections.manuals.publishable_types', ['manual']);
    config()->set('almanac.collections.manuals.mimes', ['application/pdf']);
    $rule = app(PublicationRule::class);

    $manual = DocumentModel::factory()->published()->withTerms(['type' => ['manual']])->create()->load(['owners', 'terms']);
    $brochure = DocumentModel::factory()->published()->withTerms(['type' => ['brochure']])->create()->load(['owners', 'terms']);
    $image = DocumentModel::factory()->published()->withTerms(['type' => ['manual']])->create(['mime_type' => 'image/png'])->load(['owners', 'terms']);

    expect($rule->publishes($manual))->toBeTrue()
        ->and($rule->publishes($brochure))->toBeFalse()
        ->and($rule->publishes($image))->toBeFalse();
});

it('withdraws and deletes a document and removes its chunks from every write target', function (string $action): void {
    $live = IndexGenerationModel::factory()->live()->create();
    $building = IndexGenerationModel::factory()->create();
    $document = DocumentModel::factory()->published()->create();

    foreach ([$live, $building] as $generation) {
        $this->search->createIndex($generation->name, []);
        $this->search->bulk([['index' => ['_index' => $generation->name, '_id' => 'k1']], ['document' => $document->uuid]]);
    }

    app($action)->execute($document);

    expect($this->search->documents($live->name))->toBe([])
        ->and($this->search->documents($building->name))->toBe([]);

    $document = DocumentModel::withTrashed()->find($document->id);
    expect($action === WithdrawDocumentAction::class ? $document?->status : $document?->trashed())
        ->toBe($action === WithdrawDocumentAction::class ? DocumentStatus::Withdrawn : true);
})->with([WithdrawDocumentAction::class, DeleteDocumentAction::class]);

it('renders a document resource with owners, terms and its version', function (): void {
    $document = DocumentModel::factory()->published()->fromUrl()->withOwners(['manufacturer' => ['Acme']])->withTerms(['type' => ['manual']])->withChunks(2)->create();

    $array = (new DocumentResource($document->refresh()))->resolve();

    expect($array)->toMatchArray([
        'document' => $document->slug,
        'file_url' => 'https://docs.example.com/guide.pdf',
        'version_status' => 'chunked',
        'chunk_count' => 2,
    ])->and((array) $array['owners'])->toBe(['manufacturer' => ['Acme']]);
});

it('has a factory for every document model', function (): void {
    expect(DocumentOwnerModel::factory()->create()->document)->toBeInstanceOf(DocumentModel::class)
        ->and(DocumentTermModel::factory()->create()->document)->toBeInstanceOf(DocumentModel::class)
        ->and(DocumentChunkModel::factory()->create()->version->document)->toBeInstanceOf(DocumentModel::class);
});
