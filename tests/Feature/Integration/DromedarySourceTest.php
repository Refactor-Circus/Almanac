<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Index\Support\IndexMapping;
use RefactorCircus\Almanac\Domains\Library\Exceptions\DromedarySourceRefusedException;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Library\Support\DromedarySource;
use RefactorCircus\Almanac\Facades\Almanac;

it('refuses while a collection can hold internal or restricted documents', function (): void {
    expect(fn () => Almanac::dromedarySource())->toThrow(DromedarySourceRefusedException::class, 'manuals, policies');
});

it('returns the alias as one source with the embeddings, principals and blocks hidden', function (): void {
    config()->set('almanac.collections', ['notes' => config('almanac.collections.notes')]);

    expect(Almanac::dromedarySource('Library'))->toMatchArray([
        'driver' => 'elasticsearch',
        'connection' => 'default',
        'label' => 'Library',
        'only' => ['almanac'],
        'hidden_columns' => ['passage_semantic', 'passage_semantic.*', 'principals', 'blocks'],
        'share_rows' => true,
    ])->and(Almanac::dromedarySource(assumeRestrictedKey: true))->toBeArray();
});

it('leaves only ES|QL-readable fields visible', function (): void {
    $properties = IndexMapping::for(app(Library::class))['mappings']['properties'];
    $visible = array_diff_key($properties, array_flip(DromedarySource::HIDDEN));

    expect(collect($visible)->pluck('type')->unique()->sort()->values()->all())->toBe(['date', 'integer', 'keyword', 'text']);
});
