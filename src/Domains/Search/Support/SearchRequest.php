<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use Carbon\CarbonInterface;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;
use RefactorCircus\Almanac\Domains\Library\Support\Field;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;

/**
 * A search input after the preprocessors ran and the library resolved it:
 * the collection, the fields its filters and boosts name, and the ranking
 * the config and the request settle on.
 */
final readonly class SearchRequest
{
    /**
     * @param  list<string>  $phrases
     * @param  array<string, array{field: Field, values: list<string>}>  $filters  By field key.
     * @param  array<string, array{field: Field, values: list<string>}>  $boosts  By field key.
     * @param  list<string>  $languages  The `passage.{lang}` subfields the lexical query reads.
     * @param  array<string, mixed>|null  $interpreted  The rewritten request, when a preprocessor changed it.
     */
    public function __construct(
        public Collection $collection,
        public ?string $query,
        public array $phrases,
        public array $filters,
        public array $boosts,
        public ?CarbonInterface $updatedFrom,
        public ?CarbonInterface $updatedTo,
        public RetrievalMode $mode,
        public bool $rerank,
        public bool $highlight,
        public bool $includeBoxes,
        public array $languages = [],
        public ?array $interpreted = null,
    ) {}

    /**
     * The window the outermost retriever ranks within: `page * size` and
     * retrieval candidates must fit inside it.
     */
    public function window(): int
    {
        return $this->rerank ? min(SearchSettings::rerankWindow(), SearchSettings::rankWindow()) : SearchSettings::rankWindow();
    }

    /**
     * Filter values by field key, as the events report them.
     *
     * @return array<string, list<string>>
     */
    public function filterValues(): array
    {
        return array_map(fn (array $filter): array => $filter['values'], $this->filters);
    }

    /**
     * The same request without reranking: the first stage alone, when the
     * reranker failed and `rerank.allow_failures` is on.
     */
    public function withoutRerank(): self
    {
        return new self(
            $this->collection, $this->query, $this->phrases, $this->filters, $this->boosts,
            $this->updatedFrom, $this->updatedTo, $this->mode, false, $this->highlight,
            $this->includeBoxes, $this->languages, $this->interpreted,
        );
    }
}
