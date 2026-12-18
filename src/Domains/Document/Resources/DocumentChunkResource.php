<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A stored chunk, as operators see it.
 *
 * @mixin DocumentChunkModel
 */
final class DocumentChunkResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'chunk' => $schema->string()->required(),
            'ordinal' => $schema->integer()->required(),
            'kind' => $schema->string()->required(),
            'section' => $schema->array()->items($schema->string())->required(),
            'pages' => $schema->object([
                'start' => $schema->integer()->required(),
                'end' => $schema->integer()->required(),
            ])->required(),
            'token_count' => $schema->integer()->required(),
            'context' => $schema->string()->required(),
            'text' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var DocumentChunkModel $chunk */
        $chunk = $this->resource;

        return [
            'chunk' => $chunk->key,
            'ordinal' => $chunk->ordinal,
            'kind' => $chunk->kind->value,
            'section' => $chunk->section_path,
            'pages' => ['start' => $chunk->page_start, 'end' => $chunk->page_end],
            'token_count' => $chunk->token_count,
            'context' => $chunk->context,
            'text' => $chunk->content,
        ];
    }
}
