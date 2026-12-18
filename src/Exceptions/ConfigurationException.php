<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Exceptions;

/**
 * A config entry Almanac needs is missing or wrong. Named for the entry, so
 * the fix is obvious; Almanac never falls back silently.
 */
final class ConfigurationException extends AlmanacException
{
    protected int $status = 500;

    public static function forEntry(string $entry, string $should): self
    {
        return new self("The config entry [{$entry}] must {$should}.");
    }
}
