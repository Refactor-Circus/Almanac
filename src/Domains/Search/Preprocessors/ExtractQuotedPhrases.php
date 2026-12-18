<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Preprocessors;

use RefactorCircus\Almanac\Domains\Search\Contracts\QueryPreprocessor;
use RefactorCircus\Almanac\Domains\Search\Contracts\SearchInput;

/**
 * Quoted text in the query (straight or curly double quotes) becomes an
 * exact phrase every result must contain, a `match_phrase` on
 * `passage.exact` (AC 56). The words stay in the query, unquoted, so the
 * ranking still sees them.
 */
final class ExtractQuotedPhrases implements QueryPreprocessor
{
    public function process(SearchInput $input): SearchInput
    {
        if ($input->query === null || preg_match_all('/["“”]([^"“”]+)["“”]/u', $input->query, $matches) === 0) {
            return $input;
        }

        $phrases = array_values(array_filter(array_map(trim(...), $matches[1]), fn (string $phrase): bool => $phrase !== ''));
        $query = trim((string) preg_replace('/\s+/u', ' ', strtr($input->query, ['"' => ' ', '“' => ' ', '”' => ' '])));

        return $input->with([
            'query' => $query === '' ? null : $query,
            'phrases' => array_values(array_unique([...$input->phrases, ...$phrases])),
        ]);
    }
}
