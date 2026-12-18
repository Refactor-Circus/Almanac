<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkerSettings;

/**
 * @extends Factory<DocumentVersionModel>
 */
final class DocumentVersionFactory extends Factory
{
    protected $model = DocumentVersionModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_id' => DocumentModel::factory(),
            'version_key' => 'sha256:'.hash('sha256', fake()->uuid()),
            'status' => VersionStatus::Pending,
        ];
    }

    /**
     * The chunker hash of the configured default chunker.
     */
    public static function chunkerHash(): string
    {
        return ChunkerSettings::fromConfig()->hash();
    }
}
