<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use RefactorCircus\Almanac\Domains\Document\Enums\ChunkKind;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;

/**
 * @extends Factory<DocumentChunkModel>
 */
final class DocumentChunkFactory extends Factory
{
    protected $model = DocumentChunkModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $content = fake()->sentence();
        $hash = hash('sha256', $content.fake()->uuid());

        return [
            'document_version_id' => DocumentVersionModel::factory(),
            'ordinal' => 0,
            'key' => fake()->uuid().':'.substr($hash, 0, 16),
            'content' => $content,
            'context' => 'Overview',
            'content_hash' => $hash,
            'token_count' => 8,
            'page_start' => 1,
            'page_end' => 1,
            'section_path' => ['Overview'],
            'kind' => ChunkKind::Text,
            'blocks' => [['ref' => 'p1-b1', 'page' => 1, 'box' => null]],
            'language' => 'en',
        ];
    }
}
