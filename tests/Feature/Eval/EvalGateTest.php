<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Index\Actions\PointAliasAction;
use RefactorCircus\Almanac\Domains\Index\Enums\GenerationStatus;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;

beforeEach(function (): void {
    $this->set = EvalSetModel::factory()->create();
    $this->live = IndexGenerationModel::factory()->live()->create();
    $this->next = IndexGenerationModel::factory()->create();
});

function runOn(IndexGenerationModel $generation, float $score, array $perQuery = []): EvalRunModel
{
    return EvalRunModel::factory()->scored($score, $perQuery)->create(['eval_set_id' => test()->set->id, 'generation_id' => $generation->id, 'target' => $generation->name]);
}

it('refuses a generation without a run of every set', function (): void {
    expect(fn () => app(PointAliasAction::class)->execute($this->next))->toThrow(ValidationException::class, 'has no run of the eval set');
});

it('points when the primary metric holds within the tolerance and refuses when it falls', function (): void {
    runOn($this->live, 0.60);
    runOn($this->next, 0.58);

    expect(fn () => app(PointAliasAction::class)->execute($this->next))->toThrow(ValidationException::class, 'ndcg@10 is 0.5800 against 0.6000');

    config()->set('almanac.lifecycle.tolerance', 0.05);
    expect(app(PointAliasAction::class)->execute($this->next)->status)->toBe(GenerationStatus::Live);
});

it('caps the queries that regressed', function (): void {
    config()->set('almanac.lifecycle.max_regressed_queries', 1);
    runOn($this->live, 0.5, ['q1' => 0.5, 'q2' => 0.5, 'q3' => 0.5]);
    runOn($this->next, 0.7, ['q1' => 0.4, 'q2' => 0.4, 'q3' => 1.0]);

    expect(fn () => app(PointAliasAction::class)->execute($this->next))->toThrow(ValidationException::class, '2 queries regressed');
});

it('lets the first generation point, or beats a named baseline when nothing is live', function (): void {
    $this->live->forceFill(['status' => GenerationStatus::Retired])->save();
    runOn($this->next, 0.4);
    $baseline = EvalRunModel::factory()->scored(0.5)->create(['eval_set_id' => $this->set->id, 'target' => 'external']);

    expect(fn () => app(PointAliasAction::class)->execute($this->next, false, $baseline->uuid))->toThrow(ValidationException::class);
    expect(app(PointAliasAction::class)->execute($this->next)->status)->toBe(GenerationStatus::Live);
});

it('leaves the gate open when require_eval is off', function (): void {
    config()->set('almanac.lifecycle.require_eval', false);

    expect(app(PointAliasAction::class)->execute($this->next)->status)->toBe(GenerationStatus::Live);
});
