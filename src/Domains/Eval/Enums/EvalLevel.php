<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Enums;

/**
 * What an eval set judges: whole documents (by slug) or chunks (by key).
 */
enum EvalLevel: string
{
    case Document = 'document';
    case Chunk = 'chunk';
}
