<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;

/**
 * The SafeFetcher refused a URL (AC 32): a scheme, host or address it may
 * not reach, too many redirects, a file too large, or an answer that was
 * not a success. The version is marked `unparseable` with this message.
 */
final class FetchRefusedException extends AlmanacException
{
    protected int $status = 422;

    public static function because(string $url, string $reason): self
    {
        return new self("The URL [{$url}] was not fetched: {$reason}.");
    }
}
