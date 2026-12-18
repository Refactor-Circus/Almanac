<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('creates, lists, points and retires generations', function (): void {
    config()->set('almanac.lifecycle.require_eval', false);
    $this->actingAs(admin());

    $first = $this->postJson(route('almanac.generations.store'), ['note' => 'first', 'point' => true])
        ->assertCreated()
        ->assertJsonPath('data.status', 'live')
        ->json('data.name');

    $this->travel(1)->minutes();
    $second = $this->postJson(route('almanac.generations.store'))->assertCreated()->assertJsonPath('data.status', 'building')->json('data.name');

    $this->getJson(route('almanac.generations.index'))->assertOk()->assertJsonPath('data.0.name', $second)->assertJsonCount(2, 'data');

    $this->postJson(route('almanac.generations.point', ['generation' => $second]))->assertOk()->assertJsonPath('data.status', 'live');
    $this->postJson(route('almanac.generations.retire', ['generation' => $first]), ['delete' => true])->assertOk()->assertJsonPath('data.status', 'retired');

    expect($this->search->aliasTargets('almanac'))->toBe([$second]);
});

it('compares two indexes', function (): void {
    $this->actingAs(admin());

    $this->postJson(route('almanac.generations.compare'), ['from' => 'a', 'to' => 'b', 'coverage_only' => true])
        ->assertOk()
        ->assertJsonStructure(['summary', 'documents', 'truncated']);

    $this->postJson(route('almanac.generations.compare'), ['from' => 'a', 'to' => 'a'])->assertUnprocessable()->assertJsonValidationErrors(['to']);
});

it('answers an unknown generation as not found, and refuses callers without manage_indexes', function (): void {
    $this->actingAs(admin());
    $this->postJson(route('almanac.generations.point', ['generation' => 'almanac-nope']))->assertNotFound()->assertJsonPath('message', 'Not found.');

    $this->actingAs(member(permissions: FakePermissions::install()));
    $generation = IndexGenerationModel::factory()->create();

    $this->getJson(route('almanac.generations.index'))->assertForbidden();
    $this->postJson(route('almanac.generations.store'))->assertForbidden();
    $this->postJson(route('almanac.generations.point', ['generation' => $generation->name]))->assertForbidden();
    $this->postJson(route('almanac.generations.retire', ['generation' => $generation->name]))->assertForbidden();
    $this->postJson(route('almanac.generations.compare'), ['from' => 'a', 'to' => 'b'])->assertForbidden();
});
