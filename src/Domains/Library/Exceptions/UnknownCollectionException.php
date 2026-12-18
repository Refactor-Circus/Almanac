<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;

/**
 * A collection the library does not configure (AC 65).
 */
final class UnknownCollectionException extends AlmanacException
{
    protected int $status = 404;

    /**
     * @param  list<string>  $known
     */
    public static function named(string $collection, array $known): self
    {
        $list = $known === [] ? 'none is configured' : 'the collections are '.implode(', ', $known);

        return new self("The collection [{$collection}] does not exist; {$list}.");
    }
}
