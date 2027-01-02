<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunImportedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunImportingActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunImportingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Services\RunScorer;
use RefactorCircus\Almanac\Domains\Eval\Support\TrecFormat;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Store a TREC run produced by another system (AC 69), scored by the
 * package, so it can be compared and used as the gate's `--baseline`.
 */
final class ImportEvalRunAction extends Action
{
    public function __construct(private readonly RunScorer $scorer) {}

    protected function handle(EvalSetModel $set, string $contents, string $label, ?Authenticatable $actor = null): EvalRunModel
    {
        try {
            $run = TrecFormat::run($contents);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['run' => $exception->getMessage()]);
        }

        EvalRunImportingActionEvent::dispatch($set, $label);

        try {
            $results = array_map(fn (array $rows): array => [
                'ranking' => array_column($rows, 'target'),
                'scores' => array_column($rows, 'score'),
            ], $run);
            $scored = $this->scorer->score($set, $results);

            $model = Tables::db()->transaction(fn (): EvalRunModel => EvalRunModel::query()->create([
                'eval_set_id' => $set->id,
                'target' => $label,
                'settings' => ['imported' => true],
                'metrics' => $scored['metrics'],
                'queries' => $scored['queries'],
                'ran_by_type' => $actor instanceof Model ? $actor->getMorphClass() : null,
                'ran_by_id' => $actor?->getAuthIdentifier(),
            ]));
        } catch (Throwable $exception) {
            EvalRunImportingFailedActionEvent::dispatch($exception, $set, $label);

            throw $exception;
        }

        EvalRunImportedActionEvent::dispatch($model);

        return $model;
    }
}
