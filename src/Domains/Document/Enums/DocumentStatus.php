<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Enums;

/**
 * A document's publication state.
 */
enum DocumentStatus: string
{
    case Draft = 'draft';

    case Published = 'published';

    case Withdrawn = 'withdrawn';
}
