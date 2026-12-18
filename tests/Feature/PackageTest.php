<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Almanac;

it('boots with its service provider', function (): void {
    expect(app(Almanac::class))->toBe(app(Almanac::class));
});
