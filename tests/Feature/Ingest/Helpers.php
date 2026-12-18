<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Tarmac\Domains\Parse\Enums\BlockType;
use RefactorCircus\Tarmac\Domains\Parse\Enums\Grounding;
use RefactorCircus\Tarmac\Domains\Parse\Support\Box;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedBlock;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;

/**
 * Shared by the Ingest feature tests; required by each file that uses it.
 */
function ingestGeneration(): IndexGenerationModel
{
    $generation = IndexGenerationModel::factory()->live()->create();
    test()->search->createIndex($generation->name, []);

    return $generation;
}

/**
 * A published PDF on the library disk, registered as a host would, so it
 * has a `pending` version.
 *
 * @param  array<string, mixed>  $input
 */
function ingestDiskDocument(string $slug = 'door-closer', array $input = []): DocumentModel
{
    config()->set('filesystems.disks.library', ['driver' => 'local', 'root' => storage_path('framework/testing/disks/library')]);
    Storage::disk('library')->put("{$slug}.pdf", "%PDF-1.4\n% {$slug}\n");

    return app(RegisterDocumentAction::class)->execute(RegisterDocumentData::from([
        'collection' => 'manuals',
        'slug' => $slug,
        'title' => 'Door closer guide',
        'source_type' => 'disk',
        'source_disk' => 'library',
        'source_path' => "{$slug}.pdf",
        'mime_type' => 'application/pdf',
        ...$input,
    ]));
}

/**
 * A parsed document of two sections over two pages.
 */
function ingestParsed(): ParsedDocument
{
    $box = new Box(0.1, 0.1, 0.8, 0.1);

    return new ParsedDocument(2, [
        new ParsedBlock(1, BlockType::Header, 'ACME', $box, Grounding::Measured),
        new ParsedBlock(1, BlockType::Title, 'Installation', $box, Grounding::Measured),
        new ParsedBlock(1, BlockType::Heading, '## Mounting', $box, Grounding::Measured),
        new ParsedBlock(1, BlockType::Text, 'Fix the bracket to the frame with four screws.', $box, Grounding::Measured),
        new ParsedBlock(2, BlockType::Heading, '## Adjusting', $box, Grounding::Measured),
        new ParsedBlock(2, BlockType::Text, 'Turn the backcheck valve clockwise to slow the door.', $box, Grounding::Measured),
        new ParsedBlock(2, BlockType::Footer, 'Page 2', $box, Grounding::Measured),
    ]);
}
