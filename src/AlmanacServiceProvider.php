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
        return Package::make('almanac', __NAMESPACE__)
            ->label('Almanac')
            ->server(AlmanacServer::class)
            ->feature('api', config: 'routes.enabled', default: true)
            ->feature('mcp', config: 'mcp.web.enabled', default: true)
            ->feature('history.api', config: 'keen.history.routes', default: false, strict: true)
            ->feature('history.mcp', config: 'keen.history.mcp', default: false, strict: true)
            ->feature('cortex', config: 'cortex.enabled', default: true, everyone: true)
            ->feature('rerank', config: 'search.rerank.enabled', default: false, strict: true)
            ->feature('keen', config: 'audit.enabled', default: true, everyone: true)
            ->feature('spotlight', config: 'spotlight.enabled', default: true);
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

        $this->registerHistoryRule();
        $this->registerHistoryRoute();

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
     * Almanac's history, `GET {prefix}/history` (`almanac.history.index`), in
     * its own API group while `almanac.keen.history.routes` is `true`.
     */
    private function registerHistoryRoute(): void
    {
        $this->loadApiRoutesFrom(static function (): void {
            Keen::historyRoutes('almanac');
        });
    }

    /**
     * Who may read Almanac's history, which Keen reads for it. Guests are refused.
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
