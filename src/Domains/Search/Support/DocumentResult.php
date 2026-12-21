<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

/**
 * One ranked document of a search (AC 51), ranked by its best chunk.
 */
final readonly class DocumentResult
{
    /**
     * @param  array<string, list<string>>  $owners  Owner type => labels.
     * @param  array<string, list<string>>  $terms  Taxonomy => values.
     * @param  list<Passage>  $passages
     */
    public function __construct(
        public string $document,
        public string $title,
        public string $collection,
        public ?string $fileUrl,
        public float $score,
        public array $owners,
        public array $terms,
        public ?string $updatedAt,
        public array $passages,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(bool $includeBoxes): array
    {
        return [
            'document' => $this->document,
            'title' => $this->title,
            'collection' => $this->collection,
            'file_url' => $this->fileUrl,
            'score' => $this->score,
            'owners' => $this->owners,
            'terms' => $this->terms,
            'updated_at' => $this->updatedAt,
            'passages' => array_map(fn (Passage $passage): array => $passage->toArray($includeBoxes), $this->passages),
        ];
    }
}
