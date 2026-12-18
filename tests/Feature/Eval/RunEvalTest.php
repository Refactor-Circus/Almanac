<?php

declare(strict_types=1);

use Illuminate\Auth\Access\AuthorizationException;
use RefactorCircus\Almanac\Domains\Eval\Actions\RunEvalAction;
use RefactorCircus\Almanac\Domains\Eval\Data\RunEvalData;
use RefactorCircus\Almanac\Domains\Eval\Enums\JudgmentSource;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;
use RefactorCircus\Almanac\Testing\FakeSearchClient;

/**
 * A collapsed search hit for a document.
 *
 * @return array<string, mixed>
 */
function evalHit(string $slug, float $score): array
{
    return ['_id' => $slug.':1', '_score' => $score, '_source' => [
        'collection' => 'manuals', 'document' => 'uuid-'.$slug, 'slug' => $slug, 'title' => ucfirst($slug), 'version' => 'v1',
        'chunk' => 'uuid-'.$slug.':1', 'kind' => 'text', 'section' => '', 'passage' => 'Text', 'body_offset' => 0,
        'ordinal' => 0, 'page_start' => 1, 'page_end' => 1, 'token_count' => 1, 'blocks' => [], 'visibility' => 'public', 'principals' => [],
    ]];
}

it('replays every query as a guest through document search and stores the scored run', function (): void {
    $set = EvalSetModel::factory()->create();
    EvalQueryModel::factory()->judged(['install' => 3, 'wiring' => 1])->create(['eval_set_id' => $set->id, 'key' => 'q1', 'query' => 'install a closer', 'filters' => ['manufacturer' => ['Acme']]]);
    $live = IndexGenerationModel::factory()->live()->create();
    $this->search->respondWith(fn () => FakeSearchClient::response([evalHit('brochure', 2.0), evalHit('install', 1.0)]));

    $run = app(RunEvalAction::class)->execute($set, RunEvalData::from(['mode' => 'lexical']));

    expect($run->target)->toBe('almanac')
        ->and($run->generation_id)->toBe($live->id)
        ->and($run->metric('mrr@10'))->toBe(0.5)
        ->and($run->queries['q1']['retrieved'])->toBe(['brochure', 'install'])
        ->and($run->settings['mode'])->toBe(RetrievalMode::Lexical->value);

    $body = json_encode($this->search->searchBodies()[0]);
    expect($body)->toContain('"visibility":["public"]')->toContain('Acme');
});

it('refuses an unscoped run without both abilities', function (): void {
    $set = EvalSetModel::factory()->create();

    expect(fn () => app(RunEvalAction::class)->execute($set, RunEvalData::from(['unscoped' => true]), member()))
        ->toThrow(AuthorizationException::class);
});

it('runs from the command and compares with another run', function (): void {
    $set = EvalSetModel::factory()->create(['slug' => 'hardware']);
    EvalQueryModel::factory()->judged(['install' => 3])->create(['eval_set_id' => $set->id, 'key' => 'q1']);
    $this->search->respondWith(fn () => FakeSearchClient::response([evalHit('install', 1.0)]));

    $this->artisan('almanac:eval', ['set' => 'hardware', '--compare' => 'almanac-old'])
        ->expectsOutputToContain('Fewer than 30 queries')
        ->assertSuccessful();

    expect($set->runs()->pluck('target')->all())->toEqualCanonicalizing(['almanac', 'almanac-old']);
});

it('replays a chunk-level set through passage retrieval and ranks chunk keys', function (): void {
    $set = EvalSetModel::factory()->chunks()->create();
    EvalQueryModel::factory()->judged(['uuid-install:1' => 3])->create(['eval_set_id' => $set->id, 'key' => 'q1']);
    $this->search->respondWith(fn () => FakeSearchClient::response([evalHit('brochure', 2.0), evalHit('install', 1.0)]));

    $run = app(RunEvalAction::class)->execute($set, RunEvalData::from([]));

    expect($run->queries['q1']['retrieved'])->toBe(['uuid-brochure:1', 'uuid-install:1'])
        ->and($run->metric('mrr@10'))->toBe(0.5)
        ->and($run->settings['level'])->toBe('chunk')
        ->and($this->search->calls('search'))->toHaveCount(1)
        ->and($this->search->calls('msearch'))->toBe([])
        ->and($this->search->searchBodies()[0])->not->toHaveKey('collapse');
});

it('scores model judgments only when gate_on_model_judgments is on', function (bool $gateOnModelJudgments, float $mrr): void {
    config()->set('almanac.eval.gate_on_model_judgments', $gateOnModelJudgments);
    $set = EvalSetModel::factory()->create();
    EvalQueryModel::factory()->judged(['install' => 3], JudgmentSource::Model)->create(['eval_set_id' => $set->id, 'key' => 'q1']);
    $this->search->respondWith(fn () => FakeSearchClient::response([evalHit('install', 1.0)]));

    $run = app(RunEvalAction::class)->execute($set, RunEvalData::from([]));

    expect($run->metric('mrr@10'))->toBe($mrr);
})->with([
    'off' => [false, 0.0],
    'on' => [true, 1.0],
]);
