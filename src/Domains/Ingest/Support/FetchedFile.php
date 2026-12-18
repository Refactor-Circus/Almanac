<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

/**
 * A file the SafeFetcher read: its bytes, a file name from the final URL
 * and the MIME type the server declared.
 */
final readonly class FetchedFile
{
    public function __construct(
        public string $contents,
        public string $name,
        public ?string $mimeType,
        public string $url,
    ) {}
}
