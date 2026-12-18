<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Event;
use RefactorCircus\Almanac\Domains\Index\Contracts\InferenceWarmer;
use RefactorCircus\Almanac\Domains\Index\Services\StretchInferenceWarmer;
use RefactorCircus\Almanac\Domains\Ingest\Console\Commands\BackfillGenerationCommand;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\Chunker;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\HostResolver;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\Redactor;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\TokenEstimator;
use RefactorCircus\Almanac\Domains\Ingest\Flows\BackfillGenerationFlow;
use RefactorCircus\Almanac\Domains\Ingest\Flows\IndexDocumentFlow;
use RefactorCircus\Almanac\Domains\Ingest\Flows\IngestDocumentsFlow;
use RefactorCircus\Almanac\Domains\Ingest\Flows\PruneFlow;
use RefactorCircus\Almanac\Domains\Ingest\Flows\SweepDocumentsFlow;
use RefactorCircus\Almanac\Domains\Ingest\Flows\SyncDocumentsFlow;
use RefactorCircus\Almanac\Domains\Ingest\Listeners\FailVersionOnRunFailed;
use RefactorCircus\Almanac\Domains\Ingest\Listeners\SignalIndexRunOnParseSettled;
use RefactorCircus\Almanac\Domains\Ingest\Services\NullRedactor;
use RefactorCircus\Almanac\Domains\Ingest\Services\StructuredChunker;
use RefactorCircus\Almanac\Domains\Ingest\Support\CharacterTokenEstimator;
use RefactorCircus\Almanac\Domains\Ingest\Support\SystemHostResolver;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;
use RefactorCircus\Impex\Domains\Flow\Services\FlowRegistry;
use RefactorCircus\Impex\Domains\Flow\Support\Flow;
use RefactorCircus\Impex\Domains\Run\Events\RunFailed;
use RefactorCircus\Keystone\Support\ServiceProvider;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettledActionEvent;

/**
 * Sources, flows, fetching, parsing through Tarmac and chunking.
 */
final class IngestServiceProvider extends ServiceProvider
{
    /**
     * Almanac's flows by slug.
     *
     * @var array<string, class-string<Flow>>
     */
    public const array FLOWS = [
        SyncDocumentsFlow::SLUG => SyncDocumentsFlow::class,
        IngestDocumentsFlow::SLUG => IngestDocumentsFlow::class,
        IndexDocumentFlow::SLUG => IndexDocumentFlow::class,
        SweepDocumentsFlow::SLUG => SweepDocumentsFlow::class,
        PruneFlow::SLUG => PruneFlow::class,
        BackfillGenerationFlow::SLUG => BackfillGenerationFlow::class,
    ];

    public function register(): void
    {
        $this->app->bindIf(Chunker::class, StructuredChunker::class);
        $this->app->bindIf(Redactor::class, NullRedactor::class);
        $this->app->bindIf(HostResolver::class, SystemHostResolver::class);
        $this->app->bindIf(InferenceWarmer::class, StretchInferenceWarmer::class);
        $this->app->bindIf(TokenEstimator::class, function (Container $app): TokenEstimator {
            $class = config('almanac.chunking.token_estimator');
            $estimator = $app->make(is_string($class) && $class !== '' ? $class : CharacterTokenEstimator::class);

            if (! $estimator instanceof TokenEstimator) {
                throw ConfigurationException::forEntry('almanac.chunking.token_estimator', 'name a class implementing '.TokenEstimator::class);
            }

            return $estimator;
        });

        $this->app->afterResolving(FlowRegistry::class, function (FlowRegistry $flows): void {
            foreach (self::FLOWS as $slug => $class) {
                if (! $flows->has($slug)) {
                    $flows->register($slug, $class);
                }
            }
        });
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        Event::listen(ParseSettledActionEvent::class, SignalIndexRunOnParseSettled::class);
        Event::listen(RunFailed::class, FailVersionOnRunFailed::class);

        $this->refuseNullRedaction();
        $this->mergeSchedule();

        if ($this->app->runningInConsole()) {
            $this->commands([BackfillGenerationCommand::class]);
        }
    }

    /**
     * A collection with `redact: true` needs a real Redactor (AC 35).
     */
    private function refuseNullRedaction(): void
    {
        foreach ($this->app->make(Library::class)->collections() as $collection) {
            if ($collection->redact && self::redactsNothing($this->app->make(Redactor::class))) {
                throw ConfigurationException::forEntry("almanac.collections.{$collection->key}.redact", 'stay off until a Redactor ('.Redactor::class.') is bound: the default NullRedactor removes nothing');
            }
        }
    }

    private static function redactsNothing(Redactor $redactor): bool
    {
        return $redactor instanceof NullRedactor;
    }

    /**
     * While `schedule.enabled` is on, put Almanac's crons on Impex's
     * schedule (AC 79). A slug the host scheduled itself keeps its cron.
     */
    private function mergeSchedule(): void
    {
        if (config('almanac.schedule.enabled') !== true) {
            return;
        }

        $crons = array_filter((array) config('almanac.schedule.crons', []), fn (mixed $cron, int|string $slug): bool => is_string($slug) && is_string($cron) && $cron !== '', ARRAY_FILTER_USE_BOTH);

        config()->set('impex.schedule', [...$crons, ...(array) config('impex.schedule', [])]);
    }
}
