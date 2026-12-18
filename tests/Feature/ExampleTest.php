<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Almanac;

it('resolves the singleton', function () {
    expect(app(Almanac::class))->toBeInstanceOf(Almanac::class);
});

it('returns the same instance from the container', function () {
    expect(app(Almanac::class))->toBe(app(Almanac::class));
});

it('merges the package config', function () {
    expect(config('almanac.placeholder'))->toBe('default');
});

it('registers the artisan command', function () {
    $this->artisan('almanac:placeholder')
        ->expectsOutputToContain('Almanac placeholder command executed.')
        ->assertSuccessful();
});
