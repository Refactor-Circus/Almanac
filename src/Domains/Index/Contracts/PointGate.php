<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Contracts;

use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;

/**
 * Decides whether a generation may become live (AC 40). The Eval domain's
 * gate compares eval runs; a refusal is the reason, null allows.
 */
interface PointGate
{
    public function refusal(IndexGenerationModel $target, ?IndexGenerationModel $live, ?string $baseline): ?string;
}
