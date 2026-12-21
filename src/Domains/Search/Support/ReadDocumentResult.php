<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

/**
 * What a read returns (AC 54): the document and its passages in reading
 * order.
 */
final readonly class ReadDocumentResult
{
    /**
     * @param  list<Passage>  $passages
     */
    public function __construct(
        public ?string $searchId,
        public string $document,
        public string $title,
        public string $collection,
        public ?string $fileUrl,
        public array $passages,
        public bool $includeBoxes,
    ) {}

    /**
     * The same read without its last `$count` passages, as when they do not
     * fit an output limit.
     */
    public function withoutLast(int $count): self
    {
        if ($count <= 0) {
            return $this;
        }

        return new self(
            searchId: $this->searchId,
            document: $this->document,
            title: $this->title,
            collection: $this->collection,
            fileUrl: $this->fileUrl,
            passages: array_slice($this->passages, 0, max(0, count($this->passages) - $count)),
            includeBoxes: $this->includeBoxes,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'search_id' => $this->searchId,
            'document' => $this->document,
            'title' => $this->title,
            'collection' => $this->collection,
            'file_url' => $this->fileUrl,
            'passages' => array_map(fn (Passage $passage): array => $passage->toArray($this->includeBoxes), $this->passages),
        ];
    }
}
