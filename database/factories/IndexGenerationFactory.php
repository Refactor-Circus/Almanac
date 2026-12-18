<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Index\Enums\GenerationStatus;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Support\Pipeline;

/**
 * @extends Factory<IndexGenerationModel>
 */
final class IndexGenerationFactory extends Factory
{
    protected $model = IndexGenerationModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $pipeline = Pipeline::fromConfig();

        return [
            'name' => 'almanac-'.fake()->unique()->numerify('2026########'),
            'alias' => 'almanac',
            'connection' => 'default',
            'pipeline' => $pipeline->describe(),
            'pipeline_hash' => $pipeline->hash(),
            'status' => GenerationStatus::Building,
        ];
    }

    public function live(): static
    {
        return $this->state(['status' => GenerationStatus::Live, 'pointed_at' => Carbon::now()]);
    }

    public function retired(): static
    {
        return $this->state(['status' => GenerationStatus::Retired, 'retired_at' => Carbon::now()]);
    }
}
