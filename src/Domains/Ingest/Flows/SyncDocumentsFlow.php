<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows;

use RefactorCircus\Almanac\Domains\Ingest\Concerns\StandsAsideFromOlderRuns;
use RefactorCircus\Almanac\Domains\Ingest\Flows\Steps\SyncSourceItem;
use RefactorCircus\Almanac\Domains\Ingest\Support\BatchTally;
use RefactorCircus\Almanac\Domains\Ingest\Support\ImportWindow;
use RefactorCircus\Almanac\Domains\Ingest\Support\SourceDocuments;
use RefactorCircus\Impex\Domains\Flow\Support\Flow;

/**
 * `almanac:sync` (AC 19): stream every source under `almanac.sources`
 * (changed since its window, AC 30) as an Impex batch that registers each
 * document through RegisterDocumentAction and withdraws the external ids a
 * source says are gone. It stands aside from an older sync (AC 29).
 */
final class SyncDocumentsFlow extends Flow
{
    use StandsAsideFromOlderRuns;

    public const string SLUG = 'almanac:sync';

    /**
     * @return array{sources: int, registered: int, withdrawn: int, failed: int, skipped?: bool, since?: string|null}
     */
    public function handle(?string $since = null): array
    {
        if ($this->standAside(self::SLUG)) {
            return ['sources' => 0, 'registered' => 0, 'withdrawn' => 0, 'failed' => 0, 'skipped' => true];
        }

        $run = (string) $this->context()->run->getKey();

        /** @var string|null $window */
        $window = $this->sideEffect('window', fn (): ?string => app(ImportWindow::class)->since(self::SLUG, $since, false, $run)?->toIso8601String());

        /** @var array{sources: list<string>, chunk: int, allow_failures: float, tries: int} $settings */
        $settings = $this->sideEffect('settings', fn (): array => [
            'sources' => array_values(array_filter((array) config('almanac.sources', []), is_string(...))),
            'chunk' => is_numeric(config('almanac.ingest.chunk')) ? max(1, (int) config('almanac.ingest.chunk')) : 50,
            'allow_failures' => is_numeric(config('almanac.ingest.allow_failures')) ? (float) config('almanac.ingest.allow_failures') : 0.02,
            'tries' => is_numeric(config('almanac.ingest.tries')) ? max(1, (int) config('almanac.ingest.tries')) : 2,
        ]);
        $totals = ['sources' => count($settings['sources']), 'registered' => 0, 'withdrawn' => 0, 'failed' => 0, 'since' => $window];

        foreach ($settings['sources'] as $index => $source) {
            /** @var array{batch_id: string, total: int, succeeded: int, failed: int} $summary */
            $summary = $this->batch(SourceDocuments::class, $source, $window)
                ->using(SyncSourceItem::class)
                ->chunk($settings['chunk'])
                ->allowFailures($settings['allow_failures'])
                ->tries($settings['tries'])
                ->run();

            /** @var array{outcomes: array<string, int>, documents: int} $tally */
            $tally = $this->sideEffect("tally-{$index}", fn (): array => app(BatchTally::class)->of($summary['batch_id']));

            $totals['registered'] += $tally['outcomes']['registered'] ?? 0;
            $totals['withdrawn'] += $tally['outcomes']['withdrawn'] ?? 0;
            $totals['failed'] += $summary['failed'];
        }

        return $totals;
    }
}
