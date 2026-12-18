<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Actions\CompareGenerationsAction;
use RefactorCircus\Almanac\Domains\Index\Actions\CreateGenerationAction;
use RefactorCircus\Almanac\Domains\Index\Actions\PointAliasAction;
use RefactorCircus\Almanac\Domains\Index\Actions\RetireGenerationAction;
use RefactorCircus\Almanac\Domains\Index\Contracts\PointGate;
use RefactorCircus\Almanac\Domains\Index\Data\CompareGenerationsData;
use RefactorCircus\Almanac\Domains\Index\Enums\GenerationStatus;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Support\Pipeline;
use RefactorCircus\Almanac\Testing\FakeSearchClient;

it('creates a building generation with the configured mapping and points it on first install', function (): void {
    $this->travelTo('2026-12-18 13:21');

    $generation = app(CreateGenerationAction::class)->execute('first', true);

    expect($generation->name)->toBe('almanac-202612181321')
        ->and($generation->status)->toBe(GenerationStatus::Live)
        ->and($generation->pipeline_hash)->toBe(Pipeline::fromConfig()->hash())
        ->and($this->search->aliasTargets('almanac'))->toBe(['almanac-202612181321'])
        ->and($this->search->bodies['almanac-202612181321']['mappings']['dynamic'])->toBe('strict');

    $second = app(CreateGenerationAction::class)->execute(null, true);

    expect($second->name)->toBe('almanac-202612181321-2')
        ->and($second->status)->toBe(GenerationStatus::Building);
});

it('moves the alias atomically and retires the previous generation', function (): void {
    config()->set('almanac.lifecycle.require_eval', false);
    $old = app(CreateGenerationAction::class)->execute(null, true);
    $this->travel(1)->minutes();
    $new = app(CreateGenerationAction::class)->execute();

    app(PointAliasAction::class)->execute($new);

    expect($old->refresh()->status)->toBe(GenerationStatus::Retired)
        ->and($new->refresh()->status)->toBe(GenerationStatus::Live)
        ->and($this->search->aliasTargets('almanac'))->toBe([$new->name])
        ->and(collect($this->search->calls('updateAliases'))->last()[0])->toBe([
            ['remove' => ['index' => $old->name, 'alias' => 'almanac']],
            ['add' => ['index' => $new->name, 'alias' => 'almanac']],
        ]);
});

it('refuses to point when the alias name is a concrete index', function (): void {
    $this->search->createIndex('almanac', []);
    $generation = IndexGenerationModel::factory()->create();

    expect(fn () => app(PointAliasAction::class)->execute($generation))->toThrow(ValidationException::class, 'concrete index');
});

it('refuses a point the gate refuses unless forced', function (): void {
    app()->instance(PointGate::class, new class implements PointGate
    {
        public function refusal(IndexGenerationModel $target, ?IndexGenerationModel $live, ?string $baseline): ?string
        {
            return 'ndcg@10 fell';
        }
    });
    $generation = IndexGenerationModel::factory()->create();

    expect(fn () => app(PointAliasAction::class)->execute($generation))->toThrow(ValidationException::class, 'ndcg@10 fell');

    expect(app(PointAliasAction::class)->execute($generation, true)->status)->toBe(GenerationStatus::Live);
});

it('refuses to retire the live generation and deletes an index only when asked', function (): void {
    $live = IndexGenerationModel::factory()->live()->create();
    $building = IndexGenerationModel::factory()->create();
    $this->search->createIndex($building->name, []);

    expect(fn () => app(RetireGenerationAction::class)->execute($live))->toThrow(ValidationException::class);

    app(RetireGenerationAction::class)->execute($building);
    expect($this->search->indexExists($building->name))->toBeTrue();

    app(RetireGenerationAction::class)->execute($building, true);
    expect($this->search->indexExists($building->name))->toBeFalse()
        ->and($building->refresh()->status)->toBe(GenerationStatus::Retired);
});

it('compares two indexes per sampled document', function (): void {
    $same = DocumentModel::factory()->published()->create();
    $differs = DocumentModel::factory()->published()->create();
    $missing = DocumentModel::factory()->published()->create();
    $unpublished = DocumentModel::factory()->create();
    $extra = DocumentModel::factory()->published()->create();
    $hits = fn (array $rows): array => FakeSearchClient::response(array_map(fn (array $row): array => ['_id' => uniqid(), '_source' => ['document' => $row[0], 'passage' => $row[1]]], $rows));

    $this->search->respondWith(
        $hits([[$same->uuid, 'a'], [$differs->uuid, 'b'], [$missing->uuid, 'c'], [$unpublished->uuid, 'd']]),
        $hits([[$same->uuid, 'a'], [$differs->uuid, 'B'], [$extra->uuid, 'e']]),
    );

    $result = app(CompareGenerationsAction::class)->execute(CompareGenerationsData::from(['from' => 'old', 'to' => 'new', 'seed' => 7]));

    expect($result['summary'])->toBe(['content-differs' => 1, 'extra' => 1, 'match' => 1, 'missing' => 1, 'missing-unpublished' => 1])
        ->and($this->search->searchBodies()[0]['query']['terms']['document'])->toHaveCount(5);
});
