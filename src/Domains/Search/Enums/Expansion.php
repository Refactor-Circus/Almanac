<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Enums;

/**
 * How much context a retrieved passage brings back (AC 53): the matched
 * chunk alone, its neighbours in the same section, or the whole section
 * (small-to-big retrieval).
 */
enum Expansion: string
{
    case None = 'none';

    case Neighbors = 'neighbors';

    case Section = 'section';
}
