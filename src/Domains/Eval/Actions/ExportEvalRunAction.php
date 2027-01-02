<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Actions;

use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunExportedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunExportingActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRunExportingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Support\TrecFormat;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * A run as a TREC run file (AC 69), to check with trec_eval or ir_measures.
 */
final class ExportEvalRunAction extends Action
{
    protected function handle(EvalRunModel $run): string
    {
        EvalRunExportingActionEvent::dispatch($run);

        try {
            $rows = [];

            foreach ($run->queries as $key => $query) {
                $targets = is_array($query['retrieved'] ?? null) ? $query['retrieved'] : [];
                $scores = is_array($query['scores'] ?? null) ? $query['scores'] : [];
                $count = count($targets);

                foreach (array_values($targets) as $index => $target) {
                    $score = $scores[$index] ?? null;
                    $rows[(string) $key][] = ['target' => (string) $target, 'score' => is_numeric($score) ? (float) $score : (float) ($count - $index)];
                }
            }

            $file = TrecFormat::writeRun($rows, 'almanac-'.$run->uuid);
        } catch (Throwable $exception) {
            EvalRunExportingFailedActionEvent::dispatch($exception, $run);

            throw $exception;
        }

        EvalRunExportedActionEvent::dispatch($run);

        return $file;
    }
}
