<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Enums;

/**
 * What a retrieval returns (AC 53): passages, or passages plus one context
 * string with `[n]` markers and a numbered source list.
 */
enum RetrieveFormat: string
{
    case Passages = 'passages';

    case Context = 'context';
}
