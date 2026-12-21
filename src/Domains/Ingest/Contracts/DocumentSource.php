<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Contracts;

use Carbon\CarbonInterface;
use RefactorCircus\Almanac\Domains\Ingest\Support\SourceChunk;

/**
 * A host's feed of documents (AC 19). The `almanac:sync` flow pages through
 * it with a cursor, registers what it hands back and withdraws the external
 * ids it says are gone. List a source's class under `almanac.sources`.
 */
interface DocumentSource
{
    /**
     * One page of documents after the cursor (null for the first page),
     * changed since `$since` when given (null asks for everything).
     */
    public function chunk(?string $cursor, int $size, ?CarbonInterface $since): SourceChunk;
}
