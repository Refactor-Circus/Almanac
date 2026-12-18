<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * An eval run and its metrics (overall and per kind).
 *
 * @mixin EvalRunModel
 */
final class EvalRunResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'target' => $schema->string()->description('The index, alias or imported run label.')->required(),
            'generation' => $schema->string()->nullable(),
            'settings' => $schema->object()->required(),
            'metrics' => $schema->object()->required(),
            'created_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EvalRunModel $run */
        $run = $this->resource;

        return [
            'id' => $run->uuid,
            'target' => $run->target,
            'generation' => $run->generation?->name,
            'settings' => (object) $run->settings,
            'metrics' => (object) $run->metrics,
            'created_at' => $run->created_at->toIso8601String(),
        ];
    }
}
