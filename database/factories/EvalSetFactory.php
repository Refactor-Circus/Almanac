<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use RefactorCircus\Almanac\Domains\Eval\Enums\EvalLevel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;

/**
 * @extends Factory<EvalSetModel>
 */
final class EvalSetFactory extends Factory
{
    protected $model = EvalSetModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'collection' => 'manuals',
            'level' => EvalLevel::Document,
            'primary_metric' => 'ndcg@10',
        ];
    }

    public function chunks(): static
    {
        return $this->state(['level' => EvalLevel::Chunk]);
    }
}
