<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Exceptions\IndexWriteException;
use RefactorCircus\Almanac\Domains\Index\Exceptions\PipelineChangedException;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;

function chunkedDocument(int $chunks = 3): DocumentModel
{
    return DocumentModel::factory()->published()
        ->withOwners(['manufacturer' => ['Acme']])
        ->withTerms(['type' => ['manual']])
        ->withChunks($chunks)
        ->create()
        ->refresh();
}

function liveGeneration(): IndexGenerationModel
{
    $generation = IndexGenerationModel::factory()->live()->create();
    test()->search->createIndex($generation->name, []);

    return $generation;
}

it('writes every chunk to the live and building generations as one index document each', function (): void {
    $live = liveGeneration();
    $building = IndexGenerationModel::factory()->create();
    $document = chunkedDocument();
    $version = $document->currentVersion();

    $result = app(ChunkWriter::class)->write($document, $version);

    expect($result->toArray())->toBe(['written' => 6, 'unchanged' => 0, 'removed' => 0])
        ->and($this->search->documents($live->name))->toHaveCount(3)
        ->and($this->search->documents($building->name))->toHaveCount(3);

    $chunk = $version->chunks->first();
    expect($this->search->documents($live->name)[$chunk->key])->toMatchArray([
        'collection' => 'manuals',
        'document' => $document->uuid,
        'slug' => $document->slug,
        'chunk' => $chunk->key,
        'visibility' => 'public',
        'principals' => [],
        'manufacturer' => ['Acme'],
        'type' => ['manual'],
        'passage' => $chunk->context."\n\n".$chunk->content,
        'body_offset' => mb_strlen($chunk->context."\n\n"),
    ]);
});

it('writes only missing keys, updates metadata of the rest and deletes stale keys', function (): void {
    $live = liveGeneration();
    $document = chunkedDocument(2);
    $version = $document->currentVersion();
    $this->search->bulk([['index' => ['_index' => $live->name, '_id' => 'stale']], ['document' => $document->uuid]]);
    app(ChunkWriter::class)->write($document, $version);

    $document->forceFill(['title' => 'Renamed'])->save();
    $result = app(ChunkWriter::class)->write($document->refresh(), $version);

    expect($result->toArray())->toBe(['written' => 0, 'unchanged' => 2, 'removed' => 0])
        ->and(collect($this->search->documents($live->name))->pluck('title')->unique()->all())->toBe(['Renamed']);

    $updates = collect($this->search->calls('bulk'))->last()[0];
    expect(array_key_first($updates[0]))->toBe('update')
        ->and($updates[1]['doc'])->not->toHaveKey('passage');
});

it('removes keys that left the version', function (): void {
    $live = liveGeneration();
    $document = chunkedDocument(2);
    $this->search->bulk([['index' => ['_index' => $live->name, '_id' => 'gone']], ['document' => $document->uuid]]);

    $result = app(ChunkWriter::class)->write($document, $document->currentVersion());

    expect($result->removed)->toBe(1)
        ->and($this->search->documents($live->name))->not->toHaveKey('gone');
});

it('yields between bulks with the next ordinal and resumes from it', function (): void {
    config()->set('almanac.ingest.bulk_size', 2);
    $live = liveGeneration();
    $document = chunkedDocument(5);
    $version = $document->currentVersion();

    $first = app(ChunkWriter::class)->write($document, $version, 0, fn (): bool => true);
    expect($first->next)->toBe(2)->and($this->search->documents($live->name))->toHaveCount(2);

    $rest = app(ChunkWriter::class)->write($document, $version, $first->next);
    expect($rest->next)->toBeNull()->and($this->search->documents($live->name))->toHaveCount(5);
});

it('refuses to write without a target or to a generation of another pipeline', function (): void {
    $document = chunkedDocument(1);

    expect(fn () => app(ChunkWriter::class)->write($document, $document->currentVersion()))->toThrow(IndexWriteException::class);

    IndexGenerationModel::factory()->live()->create(['pipeline_hash' => 'other']);

    expect(fn () => app(ChunkWriter::class)->write($document, $document->currentVersion()))->toThrow(PipelineChangedException::class);
});

it('throws on an item-level bulk error so the step retries', function (): void {
    liveGeneration();
    $document = chunkedDocument(1);
    $this->search->failBulkItems(['type' => 'inference_exception', 'reason' => 'model not deployed']);

    expect(fn () => app(ChunkWriter::class)->write($document, $document->currentVersion()))
        ->toThrow(IndexWriteException::class, 'model not deployed');
});
