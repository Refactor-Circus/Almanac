<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentOwnerModel;

/**
 * @extends Factory<DocumentOwnerModel>
 */
final class DocumentOwnerFactory extends Factory
{
    protected $model = DocumentOwnerModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $key = fake()->unique()->slug(2);

        return [
            'document_id' => DocumentModel::factory(),
            'owner_type' => 'manufacturer',
            'owner_key' => $key,
            'label' => $key,
            'position' => 0,
        ];
    }
}
