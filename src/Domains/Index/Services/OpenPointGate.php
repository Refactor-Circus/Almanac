<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Services;

use RefactorCircus\Almanac\Domains\Index\Contracts\PointGate;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;

/**
 * The gate when `lifecycle.require_eval` is off: every point is allowed.
 */
final class OpenPointGate implements PointGate
{
    public function refusal(IndexGenerationModel $target, ?IndexGenerationModel $live, ?string $baseline): ?string
    {
        return null;
    }
}
