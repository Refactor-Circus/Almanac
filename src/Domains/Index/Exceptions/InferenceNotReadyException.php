<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;

/**
 * An inference endpoint did not answer before a write (AC 31).
 */
final class InferenceNotReadyException extends AlmanacException
{
    protected int $status = 503;

    public static function afterAttempts(string $inferenceId, int $attempts): self
    {
        return new self("The inference endpoint [{$inferenceId}] did not answer after {$attempts} attempts; nothing was written.");
    }

    public static function unnamed(): self
    {
        return new self('No inference endpoint is named: set almanac.index.inference.semantic.id (ALMANAC_INFERENCE_ID). An unnamed semantic_text field resolves to a cluster default that changes between versions.');
    }
}
