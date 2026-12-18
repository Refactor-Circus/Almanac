<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Listeners;

use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Impex\Impex;
use RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettledActionEvent;

/**
 * Wakes the `almanac:index-document` run waiting on a parse (AC 24): when
 * Tarmac settles a parse that a version references, the version's run gets
 * the `parsed` signal with the parse's status. Impex holds a signal that
 * arrives before the run reaches its wait. The event also fires when a
 * parse starts running; only settled parses signal.
 */
final class SignalIndexRunOnParseSettled
{
    public function __construct(private readonly Impex $impex) {}

    public function handle(ParseSettledActionEvent $event): void
    {
        if (! $event->parse->status->settled()) {
            return;
        }

        $versions = DocumentVersionModel::query()
            ->where('tarmac_parse_uuid', $event->parse->uuid)
            ->whereNotNull('index_run_id')
            ->get();

        foreach ($versions as $version) {
            $run = RunModel::query()->find($version->index_run_id);

            if ($run instanceof RunModel) {
                $this->impex->signalIfRunning($run, 'parsed', ['status' => $event->parse->status->value], 'parsed:'.$event->parse->uuid);
            }
        }
    }
}
