<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Preprocessors;

use Normalizer;
use RefactorCircus\Almanac\Domains\Search\Contracts\QueryPreprocessor;
use RefactorCircus\Almanac\Domains\Search\Contracts\SearchInput;
use RefactorCircus\Almanac\Domains\Search\Support\Citations;

/**
 * Unicode-normalises the query (NFKC, so full-width and compatibility forms
 * match what was indexed), strips control and zero-width characters and
 * collapses whitespace. A query left blank becomes no query.
 */
final class TrimAndNormalize implements QueryPreprocessor
{
    public function process(SearchInput $input): SearchInput
    {
        if ($input->query === null) {
            return $input;
        }

        $query = $input->query;

        if (function_exists('normalizer_normalize')) {
            $normalized = normalizer_normalize($query, Normalizer::FORM_KC);
            $query = is_string($normalized) ? $normalized : $query;
        }

        $query = trim((string) preg_replace('/\s+/u', ' ', Citations::clean($query)));
        $query = $query === '' ? null : $query;

        return $query === $input->query ? $input : $input->with(['query' => $query]);
    }
}
