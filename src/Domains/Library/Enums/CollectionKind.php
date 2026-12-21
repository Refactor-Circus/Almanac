<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Enums;

/**
 * Where a collection's documents come from: registered by the host, or every
 * Markdown file under a disk prefix.
 */
enum CollectionKind: string
{
    case Documents = 'documents';

    case Directory = 'directory';
}
