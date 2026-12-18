<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Enums;

/**
 * What a block is to the chunk packer.
 */
enum BlockRole: string
{
    case Heading = 'heading';

    case Text = 'text';

    case List = 'list';

    case Table = 'table';

    case Figure = 'figure';

    case Caption = 'caption';
}
