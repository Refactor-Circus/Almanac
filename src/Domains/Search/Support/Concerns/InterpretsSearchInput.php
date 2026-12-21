<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support\Concerns;

/**
 * The SearchInput half both search Data classes share: what a preprocessor
 * may change, as an agent sees it under `interpreted` (AC 56).
 */
trait InterpretsSearchInput
{
    /**
     * @return array{query: string|null, phrases: list<string>, filters: array<string, list<string>>, boosts: array<string, list<string>>, mode: string|null}
     */
    public function interpretation(): array
    {
        return [
            'query' => $this->query,
            'phrases' => $this->phrases,
            'filters' => $this->filters,
            'boosts' => $this->boosts,
            'mode' => $this->mode?->value,
        ];
    }
}
