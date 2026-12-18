<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;

/**
 * No such document, or one the caller may not read: both answer the same
 * way, so a caller cannot learn that a document it may not read exists
 * (AC 65).
 */
final class DocumentNotFoundException extends AlmanacException
{
    protected int $status = 404;

    public static function named(string $document): self
    {
        return new self("The document [{$document}] does not exist, or you cannot read it. Search the library to find the documents you can read.");
    }
}
