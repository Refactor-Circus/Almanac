<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Console\Commands;

use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;

/**
 * Finds a generation by name or uuid for the index commands.
 */
final class GenerationArgument
{
    public static function find(string $value): ?IndexGenerationModel
    {
        return IndexGenerationModel::query()->where('name', $value)->orWhere('uuid', $value)->first();
    }
}
