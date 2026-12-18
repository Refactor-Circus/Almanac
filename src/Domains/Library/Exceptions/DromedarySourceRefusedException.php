<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;

/**
 * A Dromedary source was asked for while some collection can hold internal
 * or restricted documents (B-04): Dromedary bypasses the access scope.
 */
final class DromedarySourceRefusedException extends AlmanacException
{
    protected int $status = 500;

    /**
     * @param  list<string>  $collections
     */
    public static function forCollections(array $collections): self
    {
        return new self('Dromedary reads the index without Almanac\'s access scope, and the collections ['.implode(', ', $collections).'] can hold internal or restricted documents. Make every collection public-only, or pass assumeRestrictedKey: true once the read connection\'s API key is restricted to public documents by a role descriptor.');
    }
}
