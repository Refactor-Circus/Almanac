<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

/**
 * @return array<string, mixed>
 */
function apiKeyBody(string $audience, array $principals = []): array
{
    $exit = Artisan::call('almanac:index:api-key', ['audience' => $audience, '--principal' => $principals]);

    expect($exit)->toBe(0);

    /** @var array<string, mixed> */
    return json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
}

it('prints a role descriptor that reads only public documents on the alias and its generations', function (): void {
    $index = apiKeyBody('public')['role_descriptors']['almanac-public']['indices'][0];

    expect($index['names'])->toBe(['almanac', 'almanac-*'])
        ->and($index['privileges'])->toBe(['read', 'view_index_metadata'])
        ->and($index['query'])->toBe(['bool' => ['should' => [['terms' => ['visibility' => ['public']]]], 'minimum_should_match' => 1]]);
});

it('opens internal documents, and restricted ones only for the principals named', function (): void {
    $should = apiKeyBody('internal', ['role:installer'])['role_descriptors']['almanac-internal']['indices'][0]['query']['bool']['should'];

    expect($should)->toBe([
        ['terms' => ['visibility' => ['public', 'internal']]],
        ['bool' => ['filter' => [['term' => ['visibility' => 'restricted']], ['terms' => ['principals' => ['role:installer']]]]]],
    ]);
});

it('refuses an unknown audience', function (): void {
    $this->artisan('almanac:index:api-key', ['audience' => 'everyone'])
        ->expectsOutputToContain('Unknown audience [everyone]')
        ->assertFailed();
});
