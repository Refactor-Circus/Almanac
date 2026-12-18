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
