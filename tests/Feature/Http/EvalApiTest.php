<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Keystone\Testing\FakePermissions;

it('imports a set, runs it, lists its runs with metrics and records judgments', function (): void {
    $this->actingAs(admin());
    $contents = json_encode(['id' => 'q1', 'query' => 'install a closer', 'kind' => 'how-to', 'judgments' => ['install-guide' => 3]]);

    $this->postJson(route('almanac.evals.store'), ['set' => 'hardware', 'format' => 'jsonl', 'contents' => $contents])
        ->assertCreated()
        ->assertJsonPath('data.set', 'hardware')
        ->assertJsonPath('data.queries', 1);

    $this->getJson(route('almanac.evals.index'))->assertOk()->assertJsonPath('data.0.set', 'hardware');

    $run = $this->postJson(route('almanac.evals.runs.store', ['set' => 'hardware']), ['index' => 'almanac'])->assertCreated()->json('data');

    $this->getJson(route('almanac.evals.runs.index', ['set' => 'hardware']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $run['id'])
        ->assertJsonPath('data.0.metrics', $run['metrics']);

    $this->putJson(route('almanac.evals.judgments', ['set' => 'hardware']), ['judgments' => [['query' => 'q1', 'target' => 'brochure', 'grade' => 0]]])
        ->assertOk()
        ->assertJsonPath('recorded', 1);
});

it('validates imports and judgments, and answers an unknown set as not found', function (): void {
    $this->actingAs(admin());

    $this->postJson(route('almanac.evals.store'), ['set' => 'Bad Slug', 'format' => 'csv'])->assertUnprocessable()->assertJsonValidationErrors(['set', 'format', 'contents']);
    $this->getJson(route('almanac.evals.runs.index', ['set' => 'nope']))->assertNotFound();

    EvalSetModel::factory()->create(['slug' => 'hardware']);

    $this->putJson(route('almanac.evals.judgments', ['set' => 'hardware']), ['judgments' => []])->assertUnprocessable();
});

it('refuses callers without run_evals or judge', function (): void {
    $this->actingAs(member(permissions: FakePermissions::install()));
    EvalSetModel::factory()->create(['slug' => 'hardware']);

    $this->getJson(route('almanac.evals.index'))->assertForbidden();
    $this->postJson(route('almanac.evals.store'), [])->assertForbidden();
    $this->postJson(route('almanac.evals.runs.store', ['set' => 'hardware']))->assertForbidden();
    $this->getJson(route('almanac.evals.runs.index', ['set' => 'hardware']))->assertForbidden();
    $this->putJson(route('almanac.evals.judgments', ['set' => 'hardware']), [])->assertForbidden();
});
