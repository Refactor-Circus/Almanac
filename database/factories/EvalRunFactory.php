<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;

/**
 * @extends Factory<EvalRunModel>
 */
final class EvalRunFactory extends Factory
{
    protected $model = EvalRunModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'eval_set_id' => EvalSetModel::factory(),
            'target' => 'almanac',
            'settings' => [],
            'metrics' => ['overall' => ['ndcg@10' => 0.5], 'by_kind' => []],
            'queries' => [],
        ];
    }

    /**
     * @param  array<string, float>  $perQuery  Query key => primary metric value.
     */
    public function scored(float $overall, array $perQuery = [], string $metric = 'ndcg@10'): static
    {
        return $this->state([
            'metrics' => ['overall' => [$metric => $overall], 'by_kind' => []],
            'queries' => array_map(fn (float $value): array => ['metrics' => [$metric => $value]], $perQuery),
        ]);
    }
}
