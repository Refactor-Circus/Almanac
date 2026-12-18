<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Contracts;

/**
 * Counts the tokens of a text, for chunk sizes and retrieval budgets. Name a
 * class in `almanac.chunking.token_estimator`; the default counts characters
 * divided by four, which overestimates for English (conservative).
 */
interface TokenEstimator
{
    public function estimate(string $text): int;
}
