<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Library\Actions\ExportMarkdownAction;
use RefactorCircus\Almanac\Domains\Library\Data\ExportMarkdownData;

it('writes each published document with front matter, page markers and no overlap, and removes stale files', function (): void {
    $disk = Storage::fake('exports');
    $disk->put('manuals/stale.md', 'old');
    $document = DocumentModel::factory()->published()->fromUrl()->withOwners(['manufacturer' => ['Acme']])->withChunks(2)->create(['slug' => 'guide', 'title' => 'Guide']);
    DocumentModel::factory()->withChunks(1)->create();
    $chunks = $document->refresh()->currentVersion()->chunks;
    $chunks[0]->update(['content' => 'Mount the closer on the push side of the door frame.']);
    $chunks[1]->update(['content' => 'push side of the door frame. Then fit the arm.']);

    $result = app(ExportMarkdownAction::class)->execute(ExportMarkdownData::from(['collection' => 'manuals', 'disk' => 'exports', 'prefix' => 'manuals']));

    expect($result)->toBe(['written' => 1, 'removed' => 1])
        ->and($disk->get('manuals/guide.md'))->toBe(implode("\n", [
            '---',
            'title: "Guide"',
            'file_url: "https://docs.example.com/guide.pdf"',
            'owners:',
            '  manufacturer: ["Acme"]',
            'version: "'.$document->version_key.'"',
            '---',
            '',
            '<!-- page 1 -->',
            '',
            'Mount the closer on the push side of the door frame.',
            '',
            '<!-- page 2 -->',
            '',
            'Then fit the arm.',
            '',
        ]));
});
