<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;

/**
 * A document Almanac cannot hand to Tarmac: one with no file to read.
 * Retrying cannot fix it, so its version is marked `unparseable`.
 */
final class UnparseableDocumentException extends AlmanacException
{
    protected int $status = 422;

    public static function noFile(string $slug, string $sourceType): self
    {
        return new self("The document [{$slug}] has no file to parse (source type {$sourceType}); import its pages instead.");
    }
}
