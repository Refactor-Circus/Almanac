<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Data;

use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;
use RefactorCircus\Almanac\Domains\Search\Contracts\SearchInput;
use RefactorCircus\Almanac\Domains\Search\Enums\Expansion;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrieveFormat;
use RefactorCircus\Almanac\Domains\Search\Support\Concerns\InterpretsSearchInput;
use RefactorCircus\Keystone\Data\Data;

/**
 * A passage retrieval for RAG (AC 53): the search inputs plus how many
 * passages, how many from one document, the token budget, the context
 * expansion and the output format. Null limits take the `retrieve` config.
 */
final readonly class RetrievePassagesData extends Data implements SearchInput
{
    use InterpretsSearchInput;

    /**
     * @param  array<string, list<string>>  $filters  Filter-mode owner type or taxonomy (key or parameter) => values.
     * @param  array<string, list<string>>  $boosts  Boost-mode owner type (key or parameter) => values.
     * @param  list<string>  $phrases  Exact phrases every passage contains.
     */
    public function __construct(
        public ?string $query = null,
        public ?string $collection = null,
        public array $filters = [],
        public array $boosts = [],
        public ?CarbonInterface $updatedFrom = null,
        public ?CarbonInterface $updatedTo = null,
        public ?RetrievalMode $mode = null,
        public ?bool $rerank = null,
        public bool $highlight = false,
        public ?bool $includeBoxes = null,
        public ?int $topK = null,
        public ?int $maxPerDocument = null,
        public ?int $tokenBudget = null,
        public Expansion $expand = Expansion::None,
        public RetrieveFormat $format = RetrieveFormat::Passages,
        public array $phrases = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            ...SearchDocumentsData::searchRules(),
            'query' => ['required', 'string', 'max:1000'],
            'top_k' => ['nullable', 'integer', 'min:1'],
            'max_per_document' => ['nullable', 'integer', 'min:1', 'max:50'],
            'token_budget' => ['nullable', 'integer', 'min:1'],
            'expand' => ['sometimes', Rule::enum(Expansion::class)],
            'format' => ['sometimes', Rule::enum(RetrieveFormat::class)],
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
