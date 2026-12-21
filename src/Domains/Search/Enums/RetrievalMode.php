<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Enums;

/**
 * How the first stage finds candidates (D-013, AC 46): BM25 alone, the
 * semantic field alone, both fused by reciprocal rank (the default) or both
 * fused by a weighted sum of normalised scores.
 */
enum RetrievalMode: string
{
    case Lexical = 'lexical';

    case Semantic = 'semantic';

    case Hybrid = 'hybrid';

    case Linear = 'linear';
}
