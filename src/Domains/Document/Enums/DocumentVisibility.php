<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Enums;

/**
 * Who may read a document (D-017): everyone allowed to search, holders of
 * the view-internal ability, or holders of one of its principal tokens.
 */
enum DocumentVisibility: string
{
    case Public = 'public';

    case Internal = 'internal';

    case Restricted = 'restricted';
}
