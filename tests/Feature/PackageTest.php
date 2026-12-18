<?php

declare(strict_types=1);

use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use RefactorCircus\Almanac\Almanac;
use RefactorCircus\Almanac\AlmanacServiceProvider;
use RefactorCircus\Almanac\Support\Authorization\AlmanacAbilities;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use RefactorCircus\Keystone\Testing\ConfigShape;

uses(RebootsWithConfig::class);

it('registers with keystone as almanac', function (): void {
    $package = app(PackageRegistry::class)->get('almanac');

    expect($package->label)->toBe('Almanac')
        ->and($package->authorizes())->toBeTrue()
        ->and(app(Almanac::class))->toBe(app(Almanac::class));
});

it('follows the suite config pattern', function (): void {
    ConfigShape::assertFollowsSuitePattern('almanac', dirname(__DIR__, 2).'/config/almanac.php');
});

it('declares its abilities, the member role getting only search', function (): void {
    $abilities = app(Abilities::class);

    foreach (array_keys(AlmanacAbilities::ABILITIES) as $ability) {
        expect($abilities->has($ability))->toBeTrue($ability);
    }

    expect(AlmanacAbilities::grantTo('almanac.documents.search'))->toBe(['admin', 'member']);

    foreach (['view-internal', 'manage', 'purge'] as $documents) {
        expect(AlmanacAbilities::grantTo('almanac.documents.'.$documents))->toBe(['admin']);
    }

    foreach (['almanac.indexes.manage', 'almanac.evals.run', 'almanac.evals.judge', 'almanac.audit.view'] as $ability) {
        expect(AlmanacAbilities::grantTo($ability))->toBe(['admin']);
    }

    expect(AlmanacAbilities::grantTo('almanac.unknown'))->toBe([]);
});

it('asks an ability by the name the config gives it', function (): void {
    config()->set('almanac.abilities.search', 'library.search');

    expect(AlmanacAbilities::name('search'))->toBe('library.search')
        ->and(AlmanacAbilities::name('purge'))->toBe('almanac.documents.purge');
});

it('gives every model the policy the config names', function (): void {
    foreach ((array) config('almanac.policies') as $model => $policy) {
        expect(Gate::getPolicyFor($model))->toBeInstanceOf($policy);
    }
});

it('serves no web mcp when it is switched off', function (): void {
    $this->rebootWith(['almanac.mcp.web.enabled' => false]);

    expect(collect(Route::getRoutes())->contains(fn ($route): bool => $route->uri() === 'mcp/almanac'))->toBeFalse();
});

it('serves web mcp behind auth by default', function (): void {
    $route = collect(Route::getRoutes())->first(fn ($route): bool => $route->uri() === 'mcp/almanac' && in_array('POST', $route->methods(), true));

    expect($route?->gatherMiddleware())->toContain('auth:api');
});

it('publishes its config and its migrations, and loads no migration itself', function (): void {
    expect(array_keys(ServiceProvider::pathsToPublish(AlmanacServiceProvider::class, 'almanac-config')))->toHaveCount(1)
        ->and(array_keys(ServiceProvider::pathsToPublish(AlmanacServiceProvider::class, 'almanac-migrations')))->toHaveCount(1)
        ->and(array_map(realpath(...), app('migrator')->paths()))->not->toContain(realpath(__DIR__.'/../../database/migrations'));

    expect(File::isDirectory(__DIR__.'/../../database/migrations'))->toBeTrue();
});

it('lets no test make a real HTTP call, before or after a reboot', function (): void {
    expect(fn (): mixed => Http::get('https://api.va.landing.ai/v1/ade/parse'))->toThrow(StrayRequestException::class);

    $this->rebootWith([]);

    expect(fn (): mixed => Http::get('https://api.anthropic.com/v1/messages'))->toThrow(StrayRequestException::class);
});
