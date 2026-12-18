<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * An index generation.
 *
 * @mixin IndexGenerationModel
 */
final class IndexGenerationResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'name' => $schema->string()->description('The concrete index name.')->required(),
            'alias' => $schema->string()->required(),
            'status' => $schema->string()->enum(['building', 'live', 'retired'])->required(),
            'pipeline_hash' => $schema->string()->required(),
            'pointed_at' => $schema->string()->nullable(),
            'retired_at' => $schema->string()->nullable(),
            'notes' => $schema->string()->nullable(),
            'created_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var IndexGenerationModel $generation */
        $generation = $this->resource;

        return [
            'id' => $generation->uuid,
            'name' => $generation->name,
            'alias' => $generation->alias,
            'status' => $generation->status->value,
            'pipeline_hash' => $generation->pipeline_hash,
            'pointed_at' => $generation->pointed_at?->toIso8601String(),
            'retired_at' => $generation->retired_at?->toIso8601String(),
            'notes' => $generation->notes,
            'created_at' => $generation->created_at->toIso8601String(),
        ];
    }
}
