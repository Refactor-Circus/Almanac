<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Document\Enums\ChunkKind;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Document\Enums\SourceType;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentOwnerModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentTermModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;

/**
 * @extends Factory<DocumentModel>
 */
final class DocumentFactory extends Factory
{
    protected $model = DocumentModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->slug(3);

        return [
            'collection' => 'manuals',
            'slug' => $slug,
            'title' => ucfirst(str_replace('-', ' ', $slug)),
            'language' => 'en',
            'source_type' => SourceType::Inline,
            'mime_type' => 'application/pdf',
            'status' => DocumentStatus::Draft,
            'visibility' => DocumentVisibility::Public,
            'principals' => [],
            'meta' => [],
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => DocumentStatus::Published]);
    }

    public function restricted(string ...$principals): static
    {
        return $this->state(['visibility' => DocumentVisibility::Restricted, 'principals' => array_values($principals)]);
    }

    public function internal(): static
    {
        return $this->state(['visibility' => DocumentVisibility::Internal]);
    }

    public function fromUrl(string $url = 'https://docs.example.com/guide.pdf'): static
    {
        return $this->state(['source_type' => SourceType::Url, 'source_url' => $url]);
    }

    public function fromDisk(string $disk = 'library', string $path = 'guide.pdf'): static
    {
        return $this->state(['source_type' => SourceType::Disk, 'source_disk' => $disk, 'source_path' => $path]);
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => Carbon::now()->subDays(2)]);
    }

    /**
     * @param  array<string, list<string>>  $owners  Owner type => keys (the key is the label).
     */
    public function withOwners(array $owners): static
    {
        return $this->afterCreating(function (DocumentModel $document) use ($owners): void {
            $position = 0;

            foreach ($owners as $type => $keys) {
                foreach ($keys as $key) {
                    DocumentOwnerModel::query()->create(['document_id' => $document->id, 'owner_type' => $type, 'owner_key' => $key, 'label' => $key, 'position' => $position++]);
                }
            }
        });
    }

    /**
     * @param  array<string, list<string>>  $terms  Taxonomy => values.
     */
    public function withTerms(array $terms): static
    {
        return $this->afterCreating(function (DocumentModel $document) use ($terms): void {
            foreach ($terms as $taxonomy => $values) {
                foreach ($values as $value) {
                    DocumentTermModel::query()->create(['document_id' => $document->id, 'taxonomy' => $taxonomy, 'value' => $value]);
                }
            }
        });
    }

    /**
     * A chunked current version with `$count` chunks of one section, a page each.
     */
    public function withChunks(int $count = 3, VersionStatus $status = VersionStatus::Chunked): static
    {
        return $this->afterCreating(function (DocumentModel $document) use ($count, $status): void {
            $key = $document->version_key ?? 'sha256:'.hash('sha256', $document->slug);
            $document->forceFill(['version_key' => $key])->saveQuietly();

            $version = DocumentVersionModel::query()->create([
                'document_id' => $document->id,
                'version_key' => $key,
                'parser' => 'fake',
                'chunker' => 'structured',
                'chunker_hash' => DocumentVersionFactory::chunkerHash(),
                'status' => $status,
                'page_count' => $count,
                'chunk_count' => $count,
                'chunked_at' => Carbon::now(),
            ]);

            for ($ordinal = 0; $ordinal < $count; $ordinal++) {
                $content = "Paragraph {$ordinal} of {$document->title}.";
                $context = $document->title.' › Overview';
                $hash = hash('sha256', $context.$content.$version->chunker_hash);

                DocumentChunkModel::query()->create([
                    'document_version_id' => $version->id,
                    'ordinal' => $ordinal,
                    'key' => $document->uuid.':'.substr($hash, 0, 16),
                    'content' => $content,
                    'context' => $context,
                    'content_hash' => $hash,
                    'token_count' => 8,
                    'page_start' => $ordinal + 1,
                    'page_end' => $ordinal + 1,
                    'section_path' => ['Overview'],
                    'kind' => ChunkKind::Text,
                    'blocks' => [['ref' => 'p'.($ordinal + 1).'-b1', 'page' => $ordinal + 1, 'box' => null]],
                    'language' => $document->language,
                ]);
            }
        });
    }
}
