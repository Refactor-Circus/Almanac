<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A document of the library, with its owners, terms and current version.
 *
 * @mixin DocumentModel
 */
final class DocumentResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        $labels = $schema->object()->description('Values by owner type or taxonomy.');

        return [
            'id' => $schema->string()->description('The document uuid.')->required(),
            'document' => $schema->string()->description('The slug: the document\'s public id within its collection.')->required(),
            'collection' => $schema->string()->required(),
            'title' => $schema->string()->required(),
            'description' => $schema->string()->nullable(),
            'language' => $schema->string()->required(),
            'source_type' => $schema->string()->enum(['url', 'disk', 'tarmac', 'inline'])->required(),
            'file_url' => $schema->string()->nullable()->required(),
            'mime_type' => $schema->string()->nullable(),
            'status' => $schema->string()->enum(['draft', 'published', 'withdrawn'])->required(),
            'visibility' => $schema->string()->enum(['public', 'internal', 'restricted'])->required(),
            'version' => $schema->string()->nullable()->required(),
            'version_status' => $schema->string()->nullable(),
            'chunk_count' => $schema->integer()->nullable(),
            'owners' => $labels->required(),
            'terms' => $schema->object()->description('Values by taxonomy.')->required(),
            'effective_at' => $schema->string()->nullable(),
            'expires_at' => $schema->string()->nullable(),
            'external_source' => $schema->string()->nullable(),
            'external_id' => $schema->string()->nullable(),
            'updated_at' => $schema->string()->required(),
            'deleted_at' => $schema->string()->nullable(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var DocumentModel $document */
        $document = $this->resource;
        $version = $document->currentVersion();

        return [
            'id' => $document->uuid,
            'document' => $document->slug,
            'collection' => $document->collection,
            'title' => $document->title,
            'description' => $document->description,
            'language' => $document->language,
            'source_type' => $document->source_type->value,
            'file_url' => $document->fileUrl(),
            'mime_type' => $document->mime_type,
            'status' => $document->status->value,
            'visibility' => $document->visibility->value,
            'version' => $document->version_key,
            'version_status' => $version?->status->value,
            'chunk_count' => $version?->chunk_count,
            'owners' => (object) $document->ownerLabels(),
            'terms' => (object) $document->termValues(),
            'effective_at' => $document->effective_at?->toIso8601String(),
            'expires_at' => $document->expires_at?->toIso8601String(),
            'external_source' => $document->external_source,
            'external_id' => $document->external_id,
            'updated_at' => $document->updated_at->toIso8601String(),
            'deleted_at' => $document->deleted_at?->toIso8601String(),
        ];
    }
}
