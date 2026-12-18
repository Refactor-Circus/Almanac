<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Enums;

/**
 * Where a document's content comes from.
 */
enum SourceType: string
{
    case Url = 'url';

    case Disk = 'disk';

    case Tarmac = 'tarmac';

    case Inline = 'inline';
}
