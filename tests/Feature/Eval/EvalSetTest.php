<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Eval\Actions\ExportEvalRunAction;
use RefactorCircus\Almanac\Domains\Eval\Actions\ImportEvalRunAction;
use RefactorCircus\Almanac\Domains\Eval\Actions\ImportEvalSetAction;
use RefactorCircus\Almanac\Domains\Eval\Actions\RecordJudgmentsAction;
use RefactorCircus\Almanac\Domains\Eval\Data\ImportEvalSetData;
use RefactorCircus\Almanac\Domains\Eval\Data\RecordJudgmentsData;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;

function importSet(string $contents, array $overrides = []): EvalSetModel
{
    return app(ImportEvalSetAction::class)->execute(ImportEvalSetData::from(['set' => 'hardware', 'format' => 'jsonl', 'contents' => $contents, ...$overrides]));
}

it('imports JSONL queries with filters and judgments', function (): void {
    $set = importSet(implode("\n", [
        json_encode(['id' => 'q1', 'query' => 'install a closer', 'kind' => 'how-to', 'filters' => ['manufacturer' => ['Acme']], 'judgments' => ['install-guide' => 3, 'brochure' => 0]]),
        json_encode(['id' => 'q2', 'query' => 'fire rating', 'judgments' => ['fire-cert' => 2]]),
    ]));

    expect($set->collection)->toBe('manuals')
        ->and($set->queries()->pluck('key')->all())->toBe(['q1', 'q2'])
        ->and($set->queries()->first()->filters)->toBe(['manufacturer' => ['Acme']])
        ->and(EvalJudgmentModel::query()->count())->toBe(3);
});

it('re-imports by replacing queries and imported judgments while keeping human grades', function (): void {
    $set = importSet(json_encode(['id' => 'q1', 'query' => 'a', 'judgments' => ['x' => 1, 'y' => 1]])."\n".json_encode(['id' => 'q2', 'query' => 'b']));
    app(RecordJudgmentsAction::class)->execute($set, RecordJudgmentsData::from(['judgments' => [['query' => 'q1', 'target' => 'x', 'grade' => 3]]]));

    importSet(json_encode(['id' => 'q1', 'query' => 'a again', 'judgments' => ['x' => 0, 'z' => 2]]));

    expect($set->queries()->pluck('key')->all())->toBe(['q1'])
        ->and(EvalJudgmentModel::query()->orderBy('target')->get()->map(fn ($j) => [$j->target, $j->grade, $j->source->value])->all())
        ->toBe([['x', 3, 'human'], ['z', 2, 'imported']]);
});

it('imports TREC topics and qrels and refuses malformed files', function (): void {
    $set = importSet("q1\tdoor closer\n", ['format' => 'trec', 'qrels' => "q1 0 install-guide 2\n"]);

    expect(EvalJudgmentModel::query()->sole()->only('target', 'grade'))->toBe(['target' => 'install-guide', 'grade' => 2])
        ->and($set->queries()->sole()->query)->toBe('door closer')
        ->and(fn () => importSet('{not json'))->toThrow(ValidationException::class);
});

it('refuses judgments of unknown queries', function (): void {
    $set = importSet(json_encode(['id' => 'q1', 'query' => 'a']));

    expect(fn () => app(RecordJudgmentsAction::class)->execute($set, RecordJudgmentsData::from(['judgments' => [['query' => 'nope', 'target' => 'x', 'grade' => 1]]])))
        ->toThrow(ValidationException::class);
});

it('scores an imported TREC run and exports it back', function (): void {
    $set = importSet(json_encode(['id' => 'q1', 'query' => 'a', 'kind' => 'how-to', 'judgments' => ['good' => 3]]));
    $file = "q1 Q0 bad 1 2.5 bm25\nq1 Q0 good 2 1.5 bm25\n";

    $run = app(ImportEvalRunAction::class)->execute($set, $file, 'bm25');

    expect($run->target)->toBe('bm25')
        ->and($run->metric('mrr@10'))->toBe(0.5)
        ->and($run->metric('judged@10'))->toBe(0.5)
        ->and($run->metrics['by_kind']['how-to']['mrr@10'])->toBe(0.5)
        ->and(app(ExportEvalRunAction::class)->execute($run))->toBe("q1 Q0 bad 1 2.5 almanac-{$run->uuid}\nq1 Q0 good 2 1.5 almanac-{$run->uuid}\n");
});
