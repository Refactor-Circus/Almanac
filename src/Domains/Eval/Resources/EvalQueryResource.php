<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A query of an eval set.
 *
 * @mixin EvalQueryModel
 */
final class EvalQueryResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'key' => $schema->string()->required(),
            'kind' => $schema->string()->nullable(),
            'query' => $schema->string()->required(),
            'filters' => $schema->object()->required(),
            'boosts' => $schema->object()->required(),
            'notes' => $schema->string()->nullable(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EvalQueryModel $query */
        $query = $this->resource;

        return [
            'key' => $query->key,
            'kind' => $query->kind,
            'query' => $query->query,
            'filters' => (object) $query->filters,
            'boosts' => (object) $query->boosts,
            'notes' => $query->notes,
        ];
    }
}
