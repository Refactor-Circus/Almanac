<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A content version of a document and where it is in ingest.
 *
 * @mixin DocumentVersionModel
 */
final class DocumentVersionResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'version' => $schema->string()->required(),
            'status' => $schema->string()->required(),
            'parser' => $schema->string()->nullable(),
            'chunker' => $schema->string()->nullable(),
            'tarmac_document' => $schema->string()->nullable(),
            'tarmac_parse' => $schema->string()->nullable()->description('The Tarmac parse this version was chunked from.'),
            'page_count' => $schema->integer()->nullable(),
            'chunk_count' => $schema->integer()->required(),
            'chunks_written' => $schema->integer()->required(),
            'failure' => $schema->string()->nullable(),
            'parsed_at' => $schema->string()->nullable(),
            'chunked_at' => $schema->string()->nullable(),
            'indexed_at' => $schema->string()->nullable(),
            'created_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var DocumentVersionModel $version */
        $version = $this->resource;

        return [
            'version' => $version->version_key,
            'status' => $version->status->value,
            'parser' => $version->parser,
            'chunker' => $version->chunker,
            'tarmac_document' => $version->tarmac_document_uuid,
            'tarmac_parse' => $version->tarmac_parse_uuid,
            'page_count' => $version->page_count,
            'chunk_count' => $version->chunk_count,
            'chunks_written' => $version->chunks_written,
            'failure' => $version->failure,
            'parsed_at' => $version->parsed_at?->toIso8601String(),
            'chunked_at' => $version->chunked_at?->toIso8601String(),
            'indexed_at' => $version->indexed_at?->toIso8601String(),
            'created_at' => $version->created_at->toIso8601String(),
        ];
    }
}
