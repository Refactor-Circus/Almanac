<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\AiServiceProvider;
use Laravel\Mcp\Server\McpServiceProvider;
use Laravel\Passport\PassportServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Almanac\AlmanacServiceProvider;
use RefactorCircus\Almanac\Facades\Almanac;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Cortex\CortexServiceProvider;
use RefactorCircus\Cortex\Domains\VirtualAgent\Models\VirtualAgentModel;
use RefactorCircus\Impex\ImpexServiceProvider;
use RefactorCircus\Keen\KeenServiceProvider;
use RefactorCircus\Stretch\StretchServiceProvider;
use RefactorCircus\Tarmac\TarmacServiceProvider;
use RuntimeException;

abstract class TestCase extends Orchestra
{
    /**
     * The RSA key pair Passport signs and checks access tokens with, made
     * once per process (`passport:keys` writes one to storage/).
     *
     * @var array{private: string, public: string}|null
     */
    private static ?array $passportKeys = null;

    /**
     * The in-memory SearchClient every test gets: nothing reaches a cluster,
     * and no test makes a real HTTP call (LandingAI, an LLM, a fetched URL).
     */
    public FakeSearchClient $search;

    /**
     * Almanac with what it stands on: Passport (whose `auth:api` guards its
     * JSON API and MCP route by default), laravel/mcp, Keen (the audit log),
     * Impex (which runs its flows), Tarmac (which parses, with Cortex and the
     * AI SDK under it) and Stretch (the Elasticsearch client, faked in tests).
     *
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            PassportServiceProvider::class,
            AiServiceProvider::class,
            McpServiceProvider::class,
            KeenServiceProvider::class,
            ImpexServiceProvider::class,
            CortexServiceProvider::class,
            TarmacServiceProvider::class,
            StretchServiceProvider::class,
            AlmanacServiceProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Storage::fake('documents');
        Storage::fake('library');

        $this->search = Almanac::fakeSearchClient();
    }

    /**
     * Cortex's owner migration refuses to roll back while two agents share a
     * slug, and Testbench rolls back after every test, so the agents go
     * first.
     */
    protected function tearDown(): void
    {
        if ($this->app !== null && Schema::hasTable((new VirtualAgentModel)->getTable())) {
            VirtualAgentModel::query()->delete();
        }

        parent::tearDown();
    }

    /**
     * Sign the user in as a host's browser is: to the session and, through
     * the Passport cookie, to the API's `api` guard (`auth:api`). A named
     * guard signs in to that guard alone.
     *
     * @param  string|null  $guard
     */
    public function be(Authenticatable $user, $guard = null): static
    {
        parent::be($user, $guard);

        if ($guard === null) {
            $this->app?->make(AuthFactory::class)->guard('api')->setUser($user);
        }

        return $this;
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('impex.cache.store', 'array');
        $app['config']->set('filesystems.default', 'local');

        // Tarmac keeps documents on a disk of its own, runs parses inside
        // the asking call, and never waits to poll again.
        $app['config']->set('tarmac.documents.disk', 'documents');
        $app['config']->set('tarmac.flows.sync', true);
        $app['config']->set('tarmac.limits.poll_seconds', 0);

        // Passport's install: the API's `auth:api` guard on the `passport`
        // driver, and the keys `passport:keys` would write.
        $keys = self::passportKeys();
        $app['config']->set('auth.guards.api', ['driver' => 'passport', 'provider' => 'users']);
        $app['config']->set('passport.private_key', $keys['private']);
        $app['config']->set('passport.public_key', $keys['public']);

        foreach (self::library() as $key => $value) {
            $app['config']->set($key, $value);
        }
    }

    /**
     * The library every test runs against: a `manuals` collection with
     * owners and terms, an internal `policies` collection, and a public-only
     * directory collection of notes.
     *
     * @return array<string, mixed>
     */
    public static function library(): array
    {
        return [
            'almanac.index.inference.semantic.id' => 'almanac-elser',
            'almanac.search.default_collection' => 'manuals',
            'almanac.owners' => [
                'manufacturer' => ['resolver' => 'config', 'field' => 'manufacturer', 'parameter' => 'manufacturer', 'mode' => 'filter', 'label' => 'Manufacturer'],
                'product_line' => ['resolver' => 'config', 'field' => 'product_line', 'parameter' => 'product_line', 'mode' => 'boost', 'label' => 'Product line'],
            ],
            'almanac.taxonomies' => [
                'type' => ['field' => 'type', 'parameter' => 'type', 'mode' => 'filter', 'label' => 'Type'],
                'topic' => ['field' => 'topic', 'parameter' => 'topic', 'mode' => 'filter', 'label' => 'Topic'],
            ],
            'almanac.collections' => [
                'manuals' => [
                    'kind' => 'documents',
                    'label' => 'Manuals',
                    'languages' => ['en'],
                    'owner_types' => ['manufacturer', 'product_line'],
                    'taxonomies' => ['type', 'topic'],
                    'visibility_default' => 'public',
                    'allow_visibilities' => ['public', 'internal', 'restricted'],
                    'fetch' => ['allowed_hosts' => ['docs.example.com']],
                ],
                'policies' => [
                    'kind' => 'documents',
                    'label' => 'Policies',
                    'taxonomies' => ['topic'],
                    'visibility_default' => 'internal',
                    'allow_visibilities' => ['internal', 'restricted'],
                ],
                'notes' => [
                    'kind' => 'directory',
                    'label' => 'Notes',
                    'disk' => 'library',
                    'prefix' => 'notes',
                    'taxonomies' => ['topic'],
                    'visibility_default' => 'public',
                    'allow_visibilities' => ['public'],
                ],
            ],
        ];
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadLaravelMigrations();

        foreach (['keen', 'impex', 'cortex', 'tarmac'] as $package) {
            $this->loadMigrationsFrom(dirname(__DIR__).'/vendor/refactor-circus/'.$package.'/database/migrations');
        }

        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');
    }

    /**
     * @return array{private: string, public: string}
     */
    private static function passportKeys(): array
    {
        if (self::$passportKeys !== null) {
            return self::$passportKeys;
        }

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if ($key === false || $details === false || ! openssl_pkey_export($key, $private) || ! is_string($private) || ! is_string($details['key'] ?? null)) {
            throw new RuntimeException('Could not make an RSA key pair for Passport: '.openssl_error_string());
        }

        return self::$passportKeys = ['private' => $private, 'public' => $details['key']];
    }
}
