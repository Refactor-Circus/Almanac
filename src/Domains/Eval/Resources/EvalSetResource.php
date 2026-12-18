<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * An eval set.
 *
 * @mixin EvalSetModel
 */
final class EvalSetResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'set' => $schema->string()->required(),
            'collection' => $schema->string()->required(),
            'description' => $schema->string()->nullable(),
            'level' => $schema->string()->enum(['document', 'chunk'])->required(),
            'primary_metric' => $schema->string()->required(),
            'queries' => $schema->integer()->nullable(),
            'created_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EvalSetModel $set */
        $set = $this->resource;

        return [
            'set' => $set->slug,
            'collection' => $set->collection,
            'description' => $set->description,
            'level' => $set->level->value,
            'primary_metric' => $set->primary_metric,
            'queries' => is_int($set->getAttribute('queries_count')) ? $set->getAttribute('queries_count') : null,
            'created_at' => $set->created_at->toIso8601String(),
        ];
    }
}
