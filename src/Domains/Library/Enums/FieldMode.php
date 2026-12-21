<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Enums;

/**
 * How an owner type or taxonomy acts on search: it restricts results, or it
 * adds score and never excludes (for metadata that may be incomplete, D-005).
 */
enum FieldMode: string
{
    case Filter = 'filter';

    case Boost = 'boost';
}
