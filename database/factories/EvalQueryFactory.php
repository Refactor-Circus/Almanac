<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use RefactorCircus\Almanac\Domains\Eval\Enums\JudgmentSource;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;

/**
 * @extends Factory<EvalQueryModel>
 */
final class EvalQueryFactory extends Factory
{
    protected $model = EvalQueryModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'eval_set_id' => EvalSetModel::factory(),
            'key' => 'q'.fake()->unique()->numberBetween(1, 99999),
            'query' => fake()->sentence(4),
            'filters' => [],
            'boosts' => [],
        ];
    }

    /**
     * @param  array<string, int>  $grades  Target => grade.
     */
    public function judged(array $grades, JudgmentSource $source = JudgmentSource::Human): static
    {
        return $this->afterCreating(function (EvalQueryModel $query) use ($grades, $source): void {
            foreach ($grades as $target => $grade) {
                EvalJudgmentModel::query()->create(['eval_query_id' => $query->id, 'target' => (string) $target, 'grade' => $grade, 'source' => $source]);
            }
        });
    }
}
