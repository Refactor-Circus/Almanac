<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentOwnerModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * An owner of a document.
 *
 * @mixin DocumentOwnerModel
 */
final class DocumentOwnerResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->required(),
            'key' => $schema->string()->required(),
            'label' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var DocumentOwnerModel $owner */
        $owner = $this->resource;

        return [
            'type' => $owner->owner_type,
            'key' => $owner->owner_key,
            'label' => $owner->label,
        ];
    }
}
