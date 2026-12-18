<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use RefactorCircus\Almanac\Domains\Ingest\Contracts\TokenEstimator;

/**
 * Characters divided by four, rounded up: a conservative count for English
 * and the WordPiece tokenizers of ELSER and E5, so a chunk sized by it is
 * never truncated by the embedding endpoint.
 */
final class CharacterTokenEstimator implements TokenEstimator
{
    public function estimate(string $text): int
    {
        return (int) ceil(mb_strlen($text) / 4);
    }
}
