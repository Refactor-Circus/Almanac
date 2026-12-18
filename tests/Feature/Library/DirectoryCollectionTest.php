<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Library\Flows\IndexDirectoriesFlow;
use RefactorCircus\Almanac\Domains\Library\Support\FrontMatter;
use RefactorCircus\Impex\Testing\Flows;

beforeEach(function (): void {
    $this->generation = IndexGenerationModel::factory()->live()->create();
    $this->search->createIndex($this->generation->name, []);
});

it('mirrors every Markdown file under the prefix as a published, indexed document', function (): void {
    Storage::disk('library')->put('notes/setup/wiring.md', "---\ntitle: Wiring\nterms:\n  topic: [electrical, safety]\n---\n# Wiring\n\nRun the cable through the hinge.\n");
    Storage::disk('library')->put('notes/readme.markdown', "# Readme\n\nStart here.\n");
    Storage::disk('library')->put('notes/image.png', 'png');
    Storage::disk('library')->put('elsewhere.md', '# Not mine');

    Flows::assertCompleted(Flows::run(IndexDirectoriesFlow::SLUG));

    $wiring = DocumentModel::query()->where('slug', 'setup/wiring')->sole();

    expect(DocumentModel::query()->inCollection('notes')->pluck('slug')->sort()->values()->all())->toBe(['readme', 'setup/wiring'])
        ->and($wiring->title)->toBe('Wiring')
        ->and($wiring->status)->toBe(DocumentStatus::Published)
        ->and($wiring->termValues())->toBe(['topic' => ['electrical', 'safety']])
        ->and(collect($this->search->documents($this->generation->name))->pluck('slug')->unique()->sort()->values()->all())->toBe(['readme', 'setup/wiring']);
});

it('removes documents whose file is gone, and nothing when the listing is empty', function (): void {
    Storage::disk('library')->put('notes/a.md', "# A\n\nAlpha.\n");
    Storage::disk('library')->put('notes/b.md', "# B\n\nBeta.\n");
    Flows::assertCompleted(Flows::run(IndexDirectoriesFlow::SLUG));

    Storage::disk('library')->delete('notes/b.md');
    Flows::assertCompleted(Flows::run(IndexDirectoriesFlow::SLUG, ['initial' => true]));
    expect(DocumentModel::query()->inCollection('notes')->pluck('slug')->all())->toBe(['a']);

    Log::spy();
    Storage::disk('library')->delete('notes/a.md');
    Flows::assertCompleted(Flows::run(IndexDirectoriesFlow::SLUG, ['initial' => true]));
    expect(DocumentModel::query()->inCollection('notes')->pluck('slug')->all())->toBe(['a']);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => str_contains($message, 'nothing was removed'));
});

it('reads the front matter subset', function (): void {
    $matter = FrontMatter::parse("---\ntitle: \"Fire doors\"\nvisibility: internal\nprincipals:\n  - role:staff\nowners:\n  manufacturer: [Acme, \"Bolt Co\"]\n---\nBody\n");

    expect($matter->fields)->toBe([
        'title' => 'Fire doors',
        'visibility' => 'internal',
        'principals' => ['role:staff'],
        'owners' => ['manufacturer' => ['Acme', 'Bolt Co']],
    ])->and($matter->body)->toBe("Body\n")
        ->and(FrontMatter::parse('# No matter')->fields)->toBe([]);
});
