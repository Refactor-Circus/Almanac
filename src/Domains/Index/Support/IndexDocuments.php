<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Support;

use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Library\Services\Library;

/**
 * The index document of a chunk (AC 37), and the metadata part of it a
 * partial update sends without touching `passage` (AC 27).
 */
final class IndexDocuments
{
    public function __construct(private readonly Library $library) {}

    /**
     * @return array<string, mixed>
     */
    public function for(DocumentModel $document, DocumentChunkModel $chunk, string $versionKey): array
    {
        $prefix = $chunk->context === '' ? '' : $chunk->context."\n\n";

        return [
            ...$this->metadata($document),
            'version' => $versionKey,
            'chunk' => $chunk->key,
            'kind' => $chunk->kind->value,
            'language' => $chunk->language,
            'section' => implode(' › ', $chunk->section_path),
            'passage' => $prefix.$chunk->content,
            'body_offset' => mb_strlen($prefix),
            'ordinal' => $chunk->ordinal,
            'page_start' => $chunk->page_start,
            'page_end' => $chunk->page_end,
            'token_count' => $chunk->token_count,
            'blocks' => $chunk->blocks,
        ];
    }

    /**
     * The fields that follow the document rather than the chunk.
     *
     * @return array<string, mixed>
     */
    public function metadata(DocumentModel $document): array
    {
        $fields = [
            'collection' => $document->collection,
            'document' => $document->uuid,
            'slug' => $document->slug,
            'visibility' => $document->visibility->value,
            'principals' => $document->principals,
            'title' => $document->title,
            'file_url' => $document->fileUrl(),
            'updated_at' => $document->updated_at->toIso8601ZuluString(),
        ];

        $owners = $document->ownerLabels();
        $terms = $document->termValues();
        $collection = $this->library->find($document->collection);

        foreach ($collection === null ? [] : $this->library->fieldsOf($collection) as $key => $field) {
            $fields[$field->field] = ($field->isOwner ? $owners[$key] ?? [] : $terms[$key] ?? []);
        }

        return $fields;
    }
}
