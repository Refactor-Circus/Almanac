<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

/**
 * What a document search returns (AC 45): `{search_id, results, facets,
 * truncated_facets}`, plus how it ranked and, when a preprocessor rewrote
 * the request, what ran.
 */
final readonly class SearchDocumentsResult
{
    /**
     * @param  list<DocumentResult>  $results
     * @param  array<string, list<array{value: string, documents: int}>>  $facets
     * @param  list<string>  $truncatedFacets
     * @param  array<string, mixed>|null  $interpreted
     */
    public function __construct(
        public string $searchId,
        public string $collection,
        public array $results,
        public array $facets,
        public array $truncatedFacets,
        public ?string $mode,
        public bool $reranked,
        public bool $rerankFailed,
        public bool $includeBoxes,
        public int $page,
        public int $size,
        public ?array $interpreted = null,
    ) {}

    /**
     * The same result without its last `$count` documents, as when they do
     * not fit an output limit.
     */
    public function withoutLast(int $count): self
    {
        if ($count <= 0) {
            return $this;
        }

        return new self(
            searchId: $this->searchId,
            collection: $this->collection,
            results: array_slice($this->results, 0, max(0, count($this->results) - $count)),
            facets: $this->facets,
            truncatedFacets: $this->truncatedFacets,
            mode: $this->mode,
            reranked: $this->reranked,
            rerankFailed: $this->rerankFailed,
            includeBoxes: $this->includeBoxes,
            page: $this->page,
            size: $this->size,
            interpreted: $this->interpreted,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'search_id' => $this->searchId,
            'collection' => $this->collection,
            'results' => array_map(fn (DocumentResult $result): array => $result->toArray($this->includeBoxes), $this->results),
            'facets' => $this->facets,
            'truncated_facets' => $this->truncatedFacets,
            'mode' => $this->mode,
            'reranked' => $this->reranked,
            'page' => $this->page,
            'size' => $this->size,
        ];

        if ($this->rerankFailed) {
            $result['rerank_failed'] = true;
        }

        if ($this->interpreted !== null) {
            $result['interpreted'] = $this->interpreted;
        }

        return $result;
    }
}
