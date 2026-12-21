<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Services;

use RefactorCircus\Almanac\Domains\Ingest\Contracts\Redactor;

/**
 * The default Redactor: it changes nothing. Boot refuses a collection with
 * `redact: true` while this is bound, so redaction never silently does
 * nothing.
 */
final class NullRedactor implements Redactor
{
    public function redact(string $text): string
    {
        return $text;
    }
}
