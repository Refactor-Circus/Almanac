<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Listeners;

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Ingest\Flows\IndexDocumentFlow;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Impex\Domains\Run\Events\RunFailed;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;

/**
 * Marks a version `failed` when its `almanac:index-document` run fails (a
 * write that kept erroring, an inference endpoint that never answered), so
 * the next ingest picks it up again (AC 21). Its indexed chunks stay.
 */
final class FailVersionOnRunFailed
{
    public function handle(RunFailed $event): void
    {
        $run = RunModel::query()->find($event->runId);

        if (! $run instanceof RunModel || $run->flow !== IndexDocumentFlow::SLUG) {
            return;
        }

        $message = is_array($run->error) && is_string($run->error['message'] ?? null) ? $run->error['message'] : 'Its index run failed.';

        Tables::db()->transaction(fn (): int => DocumentVersionModel::query()
            ->where('index_run_id', $run->getKey())
            ->whereNotIn('status', [VersionStatus::Indexed->value, VersionStatus::Superseded->value, VersionStatus::Unparseable->value])
            ->update(['status' => VersionStatus::Failed->value, 'failure' => mb_substr($message, 0, 2000)]));
    }
}
