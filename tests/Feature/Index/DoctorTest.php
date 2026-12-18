<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Index\Actions\CreateGenerationAction;
use RefactorCircus\Almanac\Domains\Index\Services\Doctor;

it('passes on a supported cluster with answering endpoints and an agreeing alias', function (): void {
    $this->search->withEndpoint('almanac-elser');
    app(CreateGenerationAction::class)->execute(null, true);

    $checks = collect(app(Doctor::class)->run());

    expect($checks->pluck('status')->unique()->all())->toBe(['ok'])
        ->and($this->search->calls('createIndex'))->toHaveCount(1);
    $this->artisan('almanac:doctor')->assertSuccessful();
});

it('fails an old cluster, a missing endpoint, a missing rerank endpoint and pipeline drift', function (): void {
    $this->search->withInfo(['version' => ['number' => '8.15.0']]);
    $this->search->withEndpoint('almanac-elser');
    app(CreateGenerationAction::class)->execute(null, true);
    config()->set('almanac.search.rerank', ['enabled' => true, 'inference_id' => 'rerank-x']);
    config()->set('almanac.collections.manuals.chunker', ['target_tokens' => 200]);

    $failed = collect(app(Doctor::class)->run())->where('status', 'fail')->pluck('message')->implode("\n");

    expect($failed)->toContain('needs 9.1.0')
        ->toContain('Reranking is on but the cluster has no endpoint [rerank-x]')
        ->toContain('Config has changed since this generation was built');
    $this->artisan('almanac:doctor')->assertFailed();
});
