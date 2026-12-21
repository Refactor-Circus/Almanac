<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use RefactorCircus\Almanac\Domains\Eval\Enums\JudgmentSource;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;

/**
 * @extends Factory<EvalJudgmentModel>
 */
final class EvalJudgmentFactory extends Factory
{
    protected $model = EvalJudgmentModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'eval_query_id' => EvalQueryModel::factory(),
            'target' => fake()->unique()->slug(2),
            'grade' => fake()->numberBetween(0, 3),
            'source' => JudgmentSource::Human,
        ];
    }
}
