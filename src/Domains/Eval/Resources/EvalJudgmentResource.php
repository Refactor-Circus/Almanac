<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A graded judgment.
 *
 * @mixin EvalJudgmentModel
 */
final class EvalJudgmentResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'target' => $schema->string()->required(),
            'grade' => $schema->integer()->min(0)->max(3)->required(),
            'source' => $schema->string()->enum(['human', 'imported', 'model'])->required(),
            'updated_at' => $schema->string()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EvalJudgmentModel $judgment */
        $judgment = $this->resource;

        return [
            'target' => $judgment->target,
            'grade' => $judgment->grade,
            'source' => $judgment->source->value,
            'updated_at' => $judgment->updated_at->toIso8601String(),
        ];
    }
}
