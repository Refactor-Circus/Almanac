<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows;

use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Ingest\Actions\ReconcileDocumentAction;
use RefactorCircus\Almanac\Domains\Ingest\Concerns\StandsAsideFromOlderRuns;
use RefactorCircus\Almanac\Domains\Ingest\Concerns\WarmsInference;
use RefactorCircus\Almanac\Domains\Ingest\Support\BatchTally;
use RefactorCircus\Almanac\Domains\Ingest\Support\ImportWindow;
use RefactorCircus\Almanac\Domains\Ingest\Support\IngestCandidates;
use RefactorCircus\Impex\Domains\Flow\Support\Flow;

/**
 * `almanac:ingest` (AC 20): make sure there is a write target (a live or
 * building generation built with this pipeline) before anything is
 * written; stand aside from an older run (AC 29); resolve the window
 * (AC 30); warm inference when there are candidates (AC 31); then reconcile
 * every candidate (AC 21) in one Impex batch of ReconcileDocumentAction,
 * `ingest.chunk` per page, tolerating `ingest.allow_failures`, each item
 * tried `ingest.tries` times. Every outcome is counted (AC 33).
 */
final class IngestDocumentsFlow extends Flow
{
    use StandsAsideFromOlderRuns;
    use WarmsInference;

    public const string SLUG = 'almanac:ingest';

    /**
     * @param  list<string>|null  $documents  Slugs to reconcile, instead of the window.
     * @return array<string, mixed>
     */
    public function handle(?string $since = null, ?array $documents = null, bool $initial = false, bool $reparse = false, bool $rechunk = false): array
    {
        $this->sideEffect('targets', fn (): array => app(ChunkWriter::class)->checkedTargets()->map(fn (IndexGenerationModel $generation): string => $generation->name)->all());

        if ($this->standAside(self::SLUG, $initial)) {
            return [...self::counts(), 'skipped' => true];
        }

        $run = (string) $this->context()->run->getKey();

        /** @var string|null $window */
        $window = $this->sideEffect('window', fn (): ?string => app(ImportWindow::class)->since(self::SLUG, $since, $initial, $run)?->toIso8601String());

        /** @var array{chunk: int, allow_failures: float, tries: int} $settings */
        $settings = $this->sideEffect('batch-settings', fn (): array => self::batchSettings());

        /** @var int $candidates */
        $candidates = $this->sideEffect('candidates', fn (): int => (new IngestCandidates($window, $documents, $initial, $reparse, $rechunk))->count());

        if ($candidates === 0) {
            return [...self::counts(), 'since' => $window];
        }

        $this->warmInference();

        /** @var array{batch_id: string, total: int, succeeded: int, failed: int} $summary */
        $summary = $this->batch(IngestCandidates::class, $window, $documents, $initial, $reparse, $rechunk)
            ->using(ReconcileDocumentAction::class)
            ->chunk($settings['chunk'])
            ->allowFailures($settings['allow_failures'])
            ->tries($settings['tries'])
            ->run();

        /** @var array{outcomes: array<string, int>, written: int, unchanged: int, removed: int, documents: int, slugs: array<string, list<string>>} $tally */
        $tally = $this->sideEffect('tally', fn (): array => app(BatchTally::class)->of($summary['batch_id']));

        return [
            ...self::counts(),
            'documents' => $summary['total'],
            'chunks_written' => $tally['written'],
            'chunks_unchanged' => $tally['unchanged'],
            'chunks_removed' => $tally['removed'],
            'removed' => $tally['outcomes']['removed'] ?? 0,
            'started' => $tally['outcomes']['started'] ?? 0,
            'rechunked' => $tally['outcomes']['rechunked'] ?? 0,
            'superseded' => $tally['outcomes']['superseded'] ?? 0,
            'unparseable' => $tally['outcomes']['unparseable'] ?? 0,
            'failed' => $summary['failed'],
            'batch_id' => $summary['batch_id'],
            'since' => $window,
        ];
    }

    /**
     * Every count, at zero.
     *
     * @return array<string, int|string|null>
     */
    public static function counts(): array
    {
        return [
            'documents' => 0,
            'chunks_written' => 0,
            'chunks_unchanged' => 0,
            'chunks_removed' => 0,
            'removed' => 0,
            'started' => 0,
            'rechunked' => 0,
            'superseded' => 0,
            'unparseable' => 0,
            'failed' => 0,
            'batch_id' => null,
        ];
    }

    /**
     * @return array{chunk: int, allow_failures: float, tries: int}
     */
    private static function batchSettings(): array
    {
        $ingest = (array) config('almanac.ingest', []);

        return [
            'chunk' => is_numeric($ingest['chunk'] ?? null) ? max(1, (int) $ingest['chunk']) : 50,
            'allow_failures' => is_numeric($ingest['allow_failures'] ?? null) ? (float) $ingest['allow_failures'] : 0.02,
            'tries' => is_numeric($ingest['tries'] ?? null) ? max(1, (int) $ingest['tries']) : 2,
        ];
    }
}
