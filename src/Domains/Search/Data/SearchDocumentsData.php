<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Data;

use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;
use RefactorCircus\Almanac\Domains\Search\Contracts\SearchInput;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;
use RefactorCircus\Almanac\Domains\Search\Support\Concerns\InterpretsSearchInput;
use RefactorCircus\Keystone\Data\Data;

/**
 * A document search (AC 45): ranked documents of one collection, their best
 * passages, and facet counts. Without a query it is the facet listing only.
 */
final readonly class SearchDocumentsData extends Data implements SearchInput
{
    use InterpretsSearchInput;

    /**
     * @param  array<string, list<string>>  $filters  Filter-mode owner type or taxonomy (key or parameter) => values; values of one key are alternatives.
     * @param  array<string, list<string>>  $boosts  Boost-mode owner type (key or parameter) => values; never excludes.
     * @param  list<string>  $phrases  Exact phrases every result contains (ExtractQuotedPhrases fills it from quotes).
     */
    public function __construct(
        public ?string $collection = null,
        public ?string $query = null,
        public array $filters = [],
        public array $boosts = [],
        public ?CarbonInterface $updatedFrom = null,
        public ?CarbonInterface $updatedTo = null,
        public int $page = 1,
        public ?int $size = null,
        public ?RetrievalMode $mode = null,
        public ?bool $rerank = null,
        public bool $highlight = false,
        public ?bool $includeBoxes = null,
        public array $phrases = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            ...self::searchRules(),
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'size' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * The rules a document search and a passage retrieval share.
     *
     * @return array<string, mixed>
     */
    public static function searchRules(): array
    {
        return [
            'collection' => ['nullable', 'string', 'max:100'],
            'query' => ['nullable', 'string', 'max:1000'],
            'filters' => ['sometimes', 'array', 'max:20'],
            'filters.*' => ['array', 'max:100'],
            'filters.*.*' => ['string', 'max:255'],
            'boosts' => ['sometimes', 'array', 'max:20'],
            'boosts.*' => ['array', 'max:100'],
            'boosts.*.*' => ['string', 'max:255'],
            'updated_from' => ['nullable', 'date'],
            'updated_to' => ['nullable', 'date', 'after_or_equal:updated_from'],
            'mode' => ['nullable', Rule::enum(RetrievalMode::class)],
            'rerank' => ['nullable', 'boolean'],
            'highlight' => ['sometimes', 'boolean'],
            'include_boxes' => ['nullable', 'boolean'],
            'phrases' => ['sometimes', 'array', 'max:10'],
            'phrases.*' => ['string', 'max:200'],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    public function with(array $changes): static
    {
        return new self(...[...get_object_vars($this), ...$changes]);
    }
}
