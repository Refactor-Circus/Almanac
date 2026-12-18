<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Contracts;

use Carbon\CarbonInterface;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;

/**
 * What a document search and a passage retrieval share: the collection, the
 * query, filters, boosts, the date range and the ranking overrides. Query
 * preprocessors and the request builders read it through this contract.
 */
interface SearchInput
{
    public ?string $collection { get; }

    public ?string $query { get; }

    /** @var list<string> */
    public array $phrases { get; }

    /** @var array<string, list<string>> */
    public array $filters { get; }

    /** @var array<string, list<string>> */
    public array $boosts { get; }

    public ?CarbonInterface $updatedFrom { get; }

    public ?CarbonInterface $updatedTo { get; }

    public ?RetrievalMode $mode { get; }

    public ?bool $rerank { get; }

    public bool $highlight { get; }

    public ?bool $includeBoxes { get; }

    /**
     * A copy with the named fields (camelCase) replaced.
     *
     * @param  array<string, mixed>  $changes
     */
    public function with(array $changes): static;

    /**
     * What a preprocessor may change, under snake_case keys: the part of the
     * request an agent sees as `interpreted` when it differs from the input.
     *
     * @return array{query: string|null, phrases: list<string>, filters: array<string, list<string>>, boosts: array<string, list<string>>, mode: string|null}
     */
    public function interpretation(): array;
}
