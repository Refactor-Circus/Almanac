<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows;

use RefactorCircus\Almanac\Domains\Ingest\Flows\Steps\PruneRecords;
use RefactorCircus\Impex\Domains\Flow\Support\Flow;

/**
 * `almanac:prune` (AC 34): delete documents trashed longer than
 * `retention.trashed_days` and versions superseded longer than
 * `retention.superseded_days`.
 */
final class PruneFlow extends Flow
{
    public const string SLUG = 'almanac:prune';

    /**
     * @return array{documents: int, versions: int}
     */
    public function handle(): array
    {
        /** @var array{documents: int, versions: int} */
        return $this->action(PruneRecords::class)->run();
    }
}
