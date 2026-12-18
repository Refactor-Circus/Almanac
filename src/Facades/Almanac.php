<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \RefactorCircus\Almanac\Almanac
 */
class Almanac extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \RefactorCircus\Almanac\Almanac::class;
    }
}
