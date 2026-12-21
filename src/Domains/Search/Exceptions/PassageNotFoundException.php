<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;

/**
 * Nothing to read: the chunk, page or section does not exist, or the actor
 * may not read its document, which is reported the same way (AC 65).
 */
final class PassageNotFoundException extends AlmanacException
{
    protected int $status = 404;

    public static function chunk(string $key): self
    {
        return new self("The passage [{$key}] does not exist, or you cannot read it.");
    }

    public static function document(string $slug): self
    {
        return new self("The document [{$slug}] has nothing there, does not exist, or you cannot read it.");
    }
}
