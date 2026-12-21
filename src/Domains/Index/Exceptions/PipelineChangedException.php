<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;

/**
 * The generation was built with another mapping, analyzer, inference
 * endpoint or chunker than config now names (AC 44).
 */
final class PipelineChangedException extends AlmanacException
{
    public static function forGeneration(string $name): self
    {
        return new self("The pipeline of [{$name}] differs from config. Create a new generation (almanac:index:create), backfill it, evaluate it and point the alias.");
    }
}
