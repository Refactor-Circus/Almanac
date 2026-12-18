<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Services;

use Illuminate\Database\Eloquent\Builder;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Ingest\Flows\IndexDocumentFlow;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Impex\Impex;

/**
 * Starts `almanac:index-document` runs, one per document version at a time
 * (AC 22): the idempotency key is `doc:{uuid}:{version_key}`, so a retried
 * batch item finds the run it started. A version whose earlier run finished
 * (it failed, or a re-parse was asked for) gets a fresh run under
 * `doc:{uuid}:{version_key}:{n}`.
 */
final class IndexRuns
{
    public function __construct(private readonly Impex $impex) {}

    /**
     * @param  string  $purpose  `doc`, or `write` for a large document whose stored chunks write in their own run.
     */
    public function start(DocumentModel $document, string $versionKey, bool $reparse = false, string $purpose = 'doc'): RunModel
    {
        $base = "{$purpose}:{$document->uuid}:{$versionKey}";
        $runs = RunModel::query()
            ->where('flow', IndexDocumentFlow::SLUG)
            ->where(fn (Builder $query) => $query->where('idempotency_key', $base)->orWhere('idempotency_key', 'like', $base.':%'))
            ->get();
        $active = $runs->first(fn (RunModel $run): bool => $run->status->isActive());

        if ($active instanceof RunModel) {
            return $active;
        }

        return $this->impex->run(
            IndexDocumentFlow::SLUG,
            [$document->uuid, $versionKey, $reparse],
            idempotencyKey: $runs->isEmpty() ? $base : $base.':'.($runs->count() + 1),
            tags: ['almanac_document' => $document->uuid],
        );
    }
}
