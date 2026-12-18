<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Contracts;

/**
 * Wakes an inference endpoint before a write (AC 31): an adaptive-allocation
 * endpoint can take minutes to scale up from zero, and a bulk write that
 * meets a cold endpoint times out.
 */
interface InferenceWarmer
{
    /**
     * Whether the endpoint answered one inference request.
     */
    public function warm(string $inferenceId): bool;
}
