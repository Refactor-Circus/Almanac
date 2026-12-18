<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use RefactorCircus\Almanac\Domains\DomainServiceProvider;
use RefactorCircus\Almanac\Mcp\AlmanacServer;
use RefactorCircus\Almanac\Support\Authorization\AlmanacAbilities;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Auth\Authorizer;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Packages\Package;
use RefactorCircus\Keystone\Support\PackageServiceProvider;

class AlmanacServiceProvider extends PackageServiceProvider
{
    protected function definition(): Package
    {
        return Package::make('almanac', __NAMESPACE__)->label('Almanac')->server(AlmanacServer::class);
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/almanac.php', 'almanac');

        $this->registerPackage();

        $this->app->singleton(Almanac::class);

        $this->app->register(DomainServiceProvider::class);
    }

    public function boot(): void
    {
        AlmanacAbilities::define($this->app->make(Abilities::class));

        $this->registerPolicies();
        $this->registerNotFoundResponses();
        $this->registerMcpServer();

        // Keen serves Almanac's history route and tool; Almanac decides who reads it.
        $this->registerHistoryRule();

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/almanac.php' => config_path('almanac.php'),
        ], ['almanac', 'almanac-config']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['almanac', 'almanac-migrations']);
    }

    /**
     * Who may read Almanac's history, which Keen serves. Guests are refused.
     * The whole history needs `almanac.audit.view`; one record's history
     * needs `view` on it (`viewAny` on its class once it is gone). With
     * `almanac.authorization.enabled` off every signed-in user may read it.
     */
    private function registerHistoryRule(): void
    {
        Keen::authorizeHistory('almanac', function (?Authenticatable $user, Model|string|null $subject): bool {
            if ($user === null) {
                return false;
            }

            $authorizer = Authorizer::for($this->package());

            if (! $authorizer->enabled()) {
                return true;
            }

            if ($subject === null) {
                return $authorizer->allows($user, AlmanacAbilities::name('view_audit'));
            }

            return Gate::forUser($user)->allows($subject instanceof Model ? 'view' : 'viewAny', $subject);
        });
    }
}
