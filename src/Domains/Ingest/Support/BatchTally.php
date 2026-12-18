<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use RefactorCircus\Impex\Domains\Artifact\Services\PayloadStore;
use RefactorCircus\Impex\Domains\Batch\Models\BatchItemModel;
use RefactorCircus\Impex\Impex;

/**
 * Sums the results of a finished batch's items for a flow's counts (AC 33):
 * how many items ended in each outcome, the write counts, and the slugs of
 * items that reported one. Streams the items; never holds them.
 */
final class BatchTally
{
    public function __construct(
        private readonly Impex $impex,
        private readonly PayloadStore $payloads,
    ) {}

    /**
     * @return array{outcomes: array<string, int>, written: int, unchanged: int, removed: int, documents: int, slugs: array<string, list<string>>}
     */
    public function of(string $batchId): array
    {
        $tally = ['outcomes' => [], 'written' => 0, 'unchanged' => 0, 'removed' => 0, 'documents' => 0, 'slugs' => []];

        foreach ($this->impex->batchItems($batchId) as $item) {
            /** @var BatchItemModel $item */
            $result = $this->payloads->get($item->result, $item->result_artifact_id);

            if (! is_array($result)) {
                continue;
            }

            $outcome = is_string($result['outcome'] ?? null) ? $result['outcome'] : 'done';
            $tally['outcomes'][$outcome] = ($tally['outcomes'][$outcome] ?? 0) + 1;

            foreach (['written', 'unchanged', 'removed', 'documents'] as $count) {
                $tally[$count] += is_int($result[$count] ?? null) ? $result[$count] : 0;
            }

            if (is_string($result['slug'] ?? null)) {
                $tally['slugs'][$outcome][] = $result['slug'];
            }
        }

        return $tally;
    }
}
