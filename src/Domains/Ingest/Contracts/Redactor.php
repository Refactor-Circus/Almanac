<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Contracts;

/**
 * Removes personal data from chunk text before it is stored or indexed, for
 * collections with `redact: true` (AC 35). The default NullRedactor changes
 * nothing, so boot refuses `redact: true` until a host binds a real one.
 */
interface Redactor
{
    public function redact(string $text): string;
}
