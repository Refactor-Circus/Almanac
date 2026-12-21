<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Tests\Support\Hits;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('lists the collections with their filters', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));

    $this->getJson(route('almanac.collections.index'))
        ->assertOk()
        ->assertJsonPath('data.0.collection', 'manuals')
        ->assertJsonPath('data.0.default', true)
        ->assertJsonPath('data.0.filters.0', ['key' => 'manufacturer', 'parameter' => 'manufacturer', 'label' => 'Manufacturer', 'type' => 'owner', 'mode' => 'filter']);
});

it('lists a collection\'s filter values from the facets', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
    $this->search->respondWith(Hits::facets(['manufacturer' => ['Acme' => 3, 'Bolt' => 1], 'product_line' => [], 'type' => [], 'topic' => []], otherDocuments: 2));

    $this->getJson(route('almanac.collections.filters', ['collection' => 'manuals']))
        ->assertOk()
        ->assertJsonPath('collection', 'manuals')
        ->assertJsonPath('facets.manufacturer', [['value' => 'Acme', 'documents' => 3], ['value' => 'Bolt', 'documents' => 1]])
        ->assertJsonPath('truncated_facets.0', 'manufacturer');
});

it('answers an unknown collection as not found', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));

    $this->getJson(route('almanac.collections.filters', ['collection' => 'nowhere']))
        ->assertNotFound()
        ->assertJsonPath('message', fn (string $message): bool => str_starts_with($message, 'The collection [nowhere] does not exist; the collections are manuals'));
});
