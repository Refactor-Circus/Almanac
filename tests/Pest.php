<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RefactorCircus\Almanac\Support\Authorization\AlmanacAbilities;
use RefactorCircus\Almanac\Tests\PennantTestCase;
use RefactorCircus\Almanac\Tests\TestCase;
use RefactorCircus\Keystone\Testing\FakePermissions;

uses(TestCase::class)->in('Feature');
uses(PennantTestCase::class)->in('Pennant');

/**
 * Lets a test boot the application again with config set before the
 * providers boot, for what Almanac reads only at boot:
 *
 *     uses(RebootsWithConfig::class);
 *
 *     $this->rebootWith(['almanac.mcp.web.enabled' => false]);
 */
trait RebootsWithConfig
{
    /** @var array<string, mixed> */
    private static array $bootConfig = [];

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        foreach (self::$bootConfig as $key => $value) {
            $app['config']->set($key, $value);
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function rebootWith(array $config): void
    {
        self::$bootConfig = $config;

        try {
            $this->refreshApplication();
        } finally {
            self::$bootConfig = [];
            Container::setInstance($this->app);
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($this->app);
        }

        $this->cachedTestMigratorProcessors = [];
        $this->defineDatabaseMigrations();
        Http::preventStrayRequests();
        Storage::fake('documents');
        Storage::fake('library');
    }
}

function user(string $name = 'Ada Lovelace'): User
{
    return User::forceCreate(['name' => $name, 'email' => str($name)->slug().'@example.com', 'password' => 'secret']);
}

/**
 * A user holding every Almanac ability, as the built-in admin role does.
 */
function admin(string $name = 'Ada Lovelace', ?FakePermissions $permissions = null): User
{
    $user = user($name);
    $permissions ??= FakePermissions::install();

    foreach (array_keys(AlmanacAbilities::ABILITIES) as $ability) {
        $permissions->grant($user, $ability);
    }

    return $user;
}

/**
 * A user holding what the built-in member role does.
 */
function member(string $name = 'Grace Hopper', ?FakePermissions $permissions = null): User
{
    $user = user($name);
    $permissions ??= FakePermissions::install();

    foreach (AlmanacAbilities::MEMBER as $ability) {
        $permissions->grant($user, $ability);
    }

    return $user;
}
