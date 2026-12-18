<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Contracts;

use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkData;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkSource;

/**
 * Turns a parsed document into chunks, in reading order (AC 25, D-015).
 * The default binding is the StructuredChunker; bind your own to replace it.
 */
interface Chunker
{
    /**
     * @return list<ChunkData>
     */
    public function chunk(ChunkSource $source): array;
}
