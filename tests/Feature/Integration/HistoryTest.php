<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Actions\WithdrawDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Index\Actions\CreateGenerationAction;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Testing\FakePermissions;

uses(RebootsWithConfig::class);

it('decides who reads its history, refusing a guest', function (): void {
    expect(Keen::audits('almanac'))->toBeTrue()
        ->and(Keen::decidesHistory('almanac'))->toBeTrue()
        ->and(Keen::allowsHistory('almanac', null))->toBeFalse();

    $this->getJson(route('almanac.history.index'))->assertUnauthorized();
});

it('serves the whole history only with almanac.audit.view', function (): void {
    $permissions = FakePermissions::install();
    $member = member('Grace Hopper', $permissions);

    $this->actingAs($member)->getJson(route('almanac.history.index'))->assertForbidden();

    $permissions->grant($member, 'almanac.audit.view');

    $this->actingAs($member)->getJson(route('almanac.history.index'))->assertOk();
});

it('records writes and generation changes, never searches', function (): void {
    $this->actingAs(admin());

    $document = app(RegisterDocumentAction::class)->execute(RegisterDocumentData::from([
        'collection' => 'manuals', 'slug' => 'guide', 'title' => 'Guide', 'source_type' => 'inline',
    ]));
    app(WithdrawDocumentAction::class)->execute($document);
    app(CreateGenerationAction::class)->execute(null, true);

    $actions = array_column($this->getJson(route('almanac.history.index'))->assertOk()->json('data'), 'action');

    expect($actions)->toContain('document.registered', 'document.withdrawn', 'generation.created', 'alias.pointed');
});

it('serves no history with auditing off', function (): void {
    config()->set('almanac.audit.enabled', false);

    expect(Keen::audits('almanac'))->toBeFalse();

    $this->actingAs(admin())->getJson(route('almanac.history.index'))->assertNotFound();
});

it('serves its history route in its own group while the flag is on', function (): void {
    expect(Route::has('almanac.history.index'))->toBeTrue()
        ->and(route('almanac.history.index', absolute: false))->toBe('/api/almanac/history');
});

it('serves no history route while the flag is off', function (): void {
    $this->rebootWith(['almanac.keen.history.routes' => false]);

    expect(Route::has('almanac.history.index'))->toBeFalse();
});
