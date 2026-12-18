<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Enums;

/**
 * What a chunk holds.
 */
enum ChunkKind: string
{
    case Text = 'text';

    case Table = 'table';

    case Figure = 'figure';

    case List = 'list';

    case Mixed = 'mixed';
}
