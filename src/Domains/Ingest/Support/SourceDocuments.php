<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\DocumentSource;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;
use RefactorCircus\Impex\Domains\Batch\Contracts\BatchSource;
use RefactorCircus\Impex\Domains\Batch\Data\BatchChunk;
use RefactorCircus\Impex\Domains\Batch\Data\BatchChunkItem;

/**
 * A host DocumentSource as an Impex batch source (AC 19): each document to
 * register and each external id that is gone becomes one batch item.
 */
final readonly class SourceDocuments implements BatchSource
{
    public function __construct(
        private string $source,
        private ?string $since = null,
    ) {}

    public function chunk(?string $cursor, int $size): BatchChunk
    {
        $source = app($this->source);

        if (! $source instanceof DocumentSource) {
            throw ConfigurationException::forEntry('almanac.sources', 'list classes implementing '.DocumentSource::class.", and [{$this->source}] does not");
        }

        $chunk = $source->chunk($cursor, $size, $this->since === null ? null : Carbon::parse($this->since));
        $items = [];

        foreach ($chunk->documents as $document) {
            $key = $document->externalSource !== null && $document->externalId !== null
                ? "register:{$document->externalSource}:{$document->externalId}"
                : "register:{$document->collection}:{$document->slug}";

            $items[] = new BatchChunkItem($key, ['kind' => 'register', 'document' => $document->toArray()]);
        }

        foreach ($chunk->gone as $externalId) {
            $items[] = new BatchChunkItem("withdraw:{$chunk->externalSource}:{$externalId}", [
                'kind' => 'withdraw',
                'external_source' => $chunk->externalSource,
                'external_id' => $externalId,
            ]);
        }

        return $chunk->complete || $chunk->next === null ? BatchChunk::last($items) : BatchChunk::of($items, $chunk->next);
    }
}
