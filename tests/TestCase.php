<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Almanac\AlmanacServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            AlmanacServiceProvider::class,
        ];
    }
}
