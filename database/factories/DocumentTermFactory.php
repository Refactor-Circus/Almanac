<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentTermModel;

/**
 * @extends Factory<DocumentTermModel>
 */
final class DocumentTermFactory extends Factory
{
    protected $model = DocumentTermModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_id' => DocumentModel::factory(),
            'taxonomy' => 'type',
            'value' => fake()->unique()->word(),
        ];
    }
}
