<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;
use Throwable;

/**
 * The search cluster refused or did not answer.
 */
final class SearchClusterException extends AlmanacException
{
    protected int $status = 503;

    public static function during(string $operation, Throwable $previous): self
    {
        return new self("The search cluster did not answer [{$operation}]; retry in a minute.", 0, $previous);
    }
}
