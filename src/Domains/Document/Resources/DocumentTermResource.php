<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentTermModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A taxonomy term of a document.
 *
 * @mixin DocumentTermModel
 */
final class DocumentTermResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'taxonomy' => $schema->string()->required(),
            'value' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var DocumentTermModel $term */
        $term = $this->resource;

        return [
            'taxonomy' => $term->taxonomy,
            'value' => $term->value,
        ];
    }
}
