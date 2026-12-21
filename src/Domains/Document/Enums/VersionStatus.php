<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Enums;

/**
 * Where a content version is in ingest.
 */
enum VersionStatus: string
{
    case Pending = 'pending';

    case Parsing = 'parsing';

    case Parsed = 'parsed';

    case Chunked = 'chunked';

    case Indexed = 'indexed';

    case Unparseable = 'unparseable';

    case Failed = 'failed';

    case Superseded = 'superseded';

    /**
     * Whether the version holds stored chunks that can be written.
     */
    public function hasChunks(): bool
    {
        return $this === self::Chunked || $this === self::Indexed;
    }
}
