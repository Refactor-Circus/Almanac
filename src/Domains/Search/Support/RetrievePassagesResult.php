<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

/**
 * What a passage retrieval returns (AC 53): `{search_id, passages, sources,
 * context?, truncated, reranked}`. Passages are numbered from 1 in rank
 * order; `sources` lists each cited document once.
 */
final readonly class RetrievePassagesResult
{
    /**
     * @param  list<Passage>  $passages
     * @param  list<array{document: string, title: string, url: string|null}>  $sources
     * @param  array<string, mixed>|null  $interpreted
     */
    public function __construct(
        public string $searchId,
        public string $collection,
        public array $passages,
        public array $sources,
        public ?string $context,
        public bool $truncated,
        public string $mode,
        public bool $reranked,
        public bool $rerankFailed,
        public bool $includeBoxes,
        public ?array $interpreted = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'search_id' => $this->searchId,
            'collection' => $this->collection,
            'passages' => array_map(fn (Passage $passage, int $index): array => $passage->toArray($this->includeBoxes, $index + 1), $this->passages, array_keys($this->passages)),
            'sources' => $this->sources,
            'truncated' => $this->truncated,
            'mode' => $this->mode,
            'reranked' => $this->reranked,
        ];

        if ($this->context !== null) {
            $result['context'] = $this->context;
        }

        if ($this->rerankFailed) {
            $result['rerank_failed'] = true;
        }

        if ($this->interpreted !== null) {
            $result['interpreted'] = $this->interpreted;
        }

        return $result;
    }
}
