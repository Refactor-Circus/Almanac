<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Eval\Data\RecordJudgmentsData;
use RefactorCircus\Almanac\Domains\Eval\Enums\JudgmentSource;
use RefactorCircus\Almanac\Domains\Eval\Events\JudgmentsRecordedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\JudgmentsRecordingActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\JudgmentsRecordingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Record human grades on a set (AC 74). A human grade replaces any earlier
 * grade of the same target, whatever its source.
 */
final class RecordJudgmentsAction extends Action
{
    protected function handle(EvalSetModel $set, RecordJudgmentsData $data, ?Authenticatable $actor = null): int
    {
        $queries = EvalQueryModel::query()->where('eval_set_id', $set->id)->pluck('id', 'key');

        foreach ($data->judgments as $index => $judgment) {
            if (! $queries->has($judgment->query)) {
                throw ValidationException::withMessages(["judgments.{$index}.query" => "The set [{$set->slug}] has no query [{$judgment->query}]."]);
            }
        }

        JudgmentsRecordingActionEvent::dispatch($set, $data);

        try {
            Tables::db()->transaction(function () use ($data, $queries, $actor): void {
                foreach ($data->judgments as $judgment) {
                    EvalJudgmentModel::query()->updateOrCreate(
                        ['eval_query_id' => $queries->get($judgment->query), 'target' => $judgment->target],
                        [
                            'grade' => $judgment->grade,
                            'source' => JudgmentSource::Human,
                            'judged_by_type' => $actor instanceof Model ? $actor->getMorphClass() : null,
                            'judged_by_id' => $actor?->getAuthIdentifier(),
                        ],
                    );
                }
            });
        } catch (Throwable $exception) {
            JudgmentsRecordingFailedActionEvent::dispatch($exception, $set, $data);

            throw $exception;
        }

        JudgmentsRecordedActionEvent::dispatch($set, count($data->judgments));

        return count($data->judgments);
    }
}
