<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Index\Services\StretchInferenceWarmer;
use RefactorCircus\Almanac\Domains\Ingest\Actions\WarmInferenceAction;

it('warms every endpoint the pipeline writes with, with the configured server-side timeout', function (): void {
    $result = app(WarmInferenceAction::class)->execute();

    expect($result)->toBe(['ready' => true, 'endpoints' => ['almanac-elser' => true]])
        ->and($this->search->calls('inference'))->toBe([['almanac-elser', ['warm'], '20s']]);
});

it('reports an endpoint that does not answer', function (): void {
    $this->search->withEndpoint('almanac-elser', false);

    expect(app(WarmInferenceAction::class)->execute())->toBe(['ready' => false, 'endpoints' => ['almanac-elser' => false]])
        ->and(app(StretchInferenceWarmer::class)->warm('almanac-elser'))->toBeFalse();
});

it('is ready without asking when warm-up is off', function (): void {
    config()->set('almanac.warm.enabled', false);

    expect(app(WarmInferenceAction::class)->execute())->toBe(['ready' => true, 'endpoints' => []])
        ->and($this->search->calls('inference'))->toBe([]);
});
