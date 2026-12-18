<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Index\Contracts\InferenceWarmer;
use RefactorCircus\Almanac\Domains\Index\Services\StretchInferenceWarmer;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\Chunker;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\Redactor;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\TokenEstimator;
use RefactorCircus\Almanac\Domains\Ingest\IngestServiceProvider;
use RefactorCircus\Almanac\Domains\Ingest\Services\NullRedactor;
use RefactorCircus\Almanac\Domains\Ingest\Services\StructuredChunker;
use RefactorCircus\Almanac\Domains\Ingest\Support\CharacterTokenEstimator;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;
use RefactorCircus\Impex\Domains\Flow\Services\FlowRegistry;

uses(RebootsWithConfig::class);

it('binds the default chunker, token estimator, redactor and warmer', function (): void {
    expect(app(Chunker::class))->toBeInstanceOf(StructuredChunker::class)
        ->and(app(TokenEstimator::class))->toBeInstanceOf(CharacterTokenEstimator::class)
        ->and(app(TokenEstimator::class)->estimate('12345678'))->toBe(2)
        ->and(app(Redactor::class))->toBeInstanceOf(NullRedactor::class)
        ->and(app(InferenceWarmer::class))->toBeInstanceOf(StretchInferenceWarmer::class);
});

it('registers every Almanac flow with Impex', function (): void {
    $flows = app(FlowRegistry::class);

    foreach (IngestServiceProvider::FLOWS as $slug => $class) {
        expect($flows->has($slug))->toBeTrue();
    }
});

it('refuses to boot when a collection redacts and no Redactor is bound', function (): void {
    config()->set('almanac.collections.manuals.redact', true);

    expect(fn () => app()->register(IngestServiceProvider::class, force: true))
        ->toThrow(ConfigurationException::class, 'almanac.collections.manuals.redact');

    app()->instance(Redactor::class, new class implements Redactor
    {
        public function redact(string $text): string
        {
            return str_replace('secret', '[redacted]', $text);
        }
    });

    expect(app()->register(IngestServiceProvider::class, force: true))->toBeInstanceOf(IngestServiceProvider::class);
});

it('puts the Almanac crons on the Impex schedule only when enabled, keeping the host\'s own', function (): void {
    expect(config('impex.schedule'))->not->toHaveKey('almanac:ingest');

    $this->rebootWith([
        'almanac.schedule.enabled' => true,
        'almanac.schedule.crons' => ['almanac:ingest' => '*/5 * * * *', 'almanac:prune' => '0 3 * * *'],
        'impex.schedule' => ['almanac:prune' => '0 4 * * *', 'host:thing' => '* * * * *'],
    ]);

    expect(config('impex.schedule'))->toBe(['almanac:ingest' => '*/5 * * * *', 'almanac:prune' => '0 4 * * *', 'host:thing' => '* * * * *']);
});
