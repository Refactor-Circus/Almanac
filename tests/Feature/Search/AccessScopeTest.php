<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('scopes guests, members, internal readers and principal holders', function (): void {
    $permissions = FakePermissions::install();
    $member = member(permissions: $permissions);
    $staff = member('Staff', $permissions);
    $permissions->grant($staff, 'almanac.documents.view-internal');
    $outsider = user('Outsider');
    $scope = app(AccessScope::class);
    $principal = 'user:'.$outsider->getMorphClass().':'.$outsider->getKey();

    expect($scope->for(null)->readsNothing())->toBeTrue()
        ->and($scope->for($member)->visibilities)->toBe([DocumentVisibility::Public])
        ->and($scope->for($staff)->visibilities)->toBe([DocumentVisibility::Public, DocumentVisibility::Internal])
        ->and($scope->for($outsider)->visibilities)->toBe([])
        ->and($scope->for($outsider)->principals)->toBe([$principal]);

    config()->set('almanac.search.guests', true);
    expect($scope->for(null)->visibilities)->toBe([DocumentVisibility::Public]);
});

it('pre-filters by visibility or by restricted principals, and matches nothing when it reads nothing', function (): void {
    $permissions = FakePermissions::install();
    $member = member(permissions: $permissions);
    $principal = 'user:'.$member->getMorphClass().':'.$member->getKey();

    expect(app(AccessScope::class)->for($member)->clause())->toBe(['bool' => ['should' => [
        ['terms' => ['visibility' => ['public']]],
        ['bool' => ['filter' => [['term' => ['visibility' => 'restricted']], ['terms' => ['principals' => [$principal]]]]]],
    ], 'minimum_should_match' => 1]])
        ->and(app(AccessScope::class)->for(null)->clause())->toEqual(['bool' => ['must_not' => [['match_all' => (object) []]]]]);
});
