<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Contracts;

/**
 * A query-understanding hook (AC 56), run in the order `search.preprocessors`
 * lists them. It may rewrite the query, add filters, boosts or phrases, or
 * switch the mode, and returns the input of the same class it was given.
 */
interface QueryPreprocessor
{
    /**
     * @template T of SearchInput
     *
     * @param  T  $input
     * @return T
     */
    public function process(SearchInput $input): SearchInput;
}
