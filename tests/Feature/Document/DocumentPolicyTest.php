<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Gate;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('lets readers view what the access scope allows and managers everything', function (): void {
    $permissions = FakePermissions::install();
    $member = member(permissions: $permissions);
    $admin = admin('Admin', $permissions);
    $public = DocumentModel::factory()->published()->create();
    $internal = DocumentModel::factory()->published()->internal()->create();
    $restricted = DocumentModel::factory()->published()->restricted('user:'.$member->getMorphClass().':'.$member->getKey())->create();
    $other = DocumentModel::factory()->published()->restricted('role:auditors')->create();

    expect(Gate::forUser($member)->allows('view', $public))->toBeTrue()
        ->and(Gate::forUser($member)->allows('view', $internal))->toBeFalse()
        ->and(Gate::forUser($member)->allows('view', $restricted))->toBeTrue()
        ->and(Gate::forUser($member)->allows('view', $other))->toBeFalse()
        ->and(Gate::forUser($member)->allows('update', $public))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('view', $other))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('purge', $other))->toBeTrue();
});

it('shows public documents to guests only when guests may search', function (bool $guests): void {
    config()->set('almanac.search.guests', $guests);
    $public = DocumentModel::factory()->published()->create();

    expect(Gate::forUser(null)->allows('view', $public))->toBe($guests);
})->with([true, false]);
