<?php

declare(strict_types=1);

use Laravel\Pennant\Feature;
use RefactorCircus\Almanac\Domains\Search\Support\SearchSettings;

it('defines a flag for each of its features', function (): void {
    expect(Feature::defined())->toContain('almanac.api', 'almanac.mcp', 'almanac.history.api', 'almanac.history.mcp', 'almanac.cortex', 'almanac.rerank');
});

it('reranks for the one user whose flag is on', function (): void {
    $user = user();
    Feature::for($user)->activate('almanac.rerank');

    expect(SearchSettings::rerankEnabled())->toBeFalse();

    $this->actingAs($user);

    expect(SearchSettings::rerankEnabled())->toBeTrue();
});
