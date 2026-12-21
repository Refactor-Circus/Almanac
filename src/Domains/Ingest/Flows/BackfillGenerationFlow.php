<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Enums\GenerationStatus;
use RefactorCircus\Almanac\Domains\Index\Exceptions\PipelineChangedException;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Support\Pipeline;
use RefactorCircus\Almanac\Domains\Ingest\Concerns\WarmsInference;
use RefactorCircus\Almanac\Domains\Ingest\Flows\Steps\BackfillDocument;
use RefactorCircus\Almanac\Domains\Ingest\Support\BackfillCandidates;
use RefactorCircus\Almanac\Domains\Ingest\Support\BatchTally;
use RefactorCircus\Impex\Domains\Flow\Support\Flow;

/**
 * `almanac:index:backfill` (AC 41): fill a building generation from
 * `document_chunks`, never calling Tarmac. With `rechunk` each version is
 * re-chunked from its stored parse first (for a chunker change). Documents
 * without a chunked current version are listed as `unchunked` and left to
 * `almanac:ingest`.
 */
final class BackfillGenerationFlow extends Flow
{
    use WarmsInference;

    public const string SLUG = 'almanac:index:backfill';

    /**
     * @param  string  $generation  The generation's uuid.
     * @return array{generation: string, documents: int, chunks_written: int, chunks_unchanged: int, rechunked: int, unchunked: list<string>, failed: int, batch_id: string|null}
     */
    public function handle(string $generation, bool $rechunk = false): array
    {
        /** @var array{uuid: string, name: string, documents: int, chunk: int} $target */
        $target = $this->sideEffect('generation', fn (): array => [
            ...self::check($generation)->only(['uuid', 'name']),
            'documents' => BackfillCandidates::count(),
            'chunk' => is_numeric(config('almanac.ingest.chunk')) ? max(1, (int) config('almanac.ingest.chunk')) : 50,
        ]);

        if ($target['documents'] === 0) {
            return ['generation' => $target['name'], 'documents' => 0, 'chunks_written' => 0, 'chunks_unchanged' => 0, 'rechunked' => 0, 'unchunked' => [], 'failed' => 0, 'batch_id' => null];
        }

        $this->warmInference();

        /** @var array{batch_id: string, total: int, succeeded: int, failed: int} $summary */
        $summary = $this->batch(BackfillCandidates::class, $target['uuid'], $rechunk)
            ->using(BackfillDocument::class)
            ->chunk($target['chunk'])
            ->tries(2)
            ->run();

        /** @var array{outcomes: array<string, int>, written: int, unchanged: int, slugs: array<string, list<string>>} $tally */
        $tally = $this->sideEffect('tally', fn (): array => app(BatchTally::class)->of($summary['batch_id']));

        return [
            'generation' => $target['name'],
            'documents' => $summary['total'],
            'chunks_written' => $tally['written'],
            'chunks_unchanged' => $tally['unchanged'],
            'rechunked' => $tally['outcomes']['rechunked'] ?? 0,
            'unchunked' => $tally['slugs']['unchunked'] ?? [],
            'failed' => $summary['failed'],
            'batch_id' => $summary['batch_id'],
        ];
    }

    /**
     * The generation, refused unless it is building and built with the
     * pipeline in force.
     */
    public static function check(string $generation): IndexGenerationModel
    {
        $model = IndexGenerationModel::query()->where('uuid', $generation)->orWhere('name', $generation)->first();

        if ($model === null) {
            throw ValidationException::withMessages(['generation' => "The generation [{$generation}] does not exist."]);
        }

        if ($model->status !== GenerationStatus::Building) {
            throw ValidationException::withMessages(['generation' => "The generation [{$model->name}] is {$model->status->value}; only a building generation is backfilled."]);
        }

        if ($model->pipeline_hash !== Pipeline::fromConfig()->hash()) {
            throw PipelineChangedException::forGeneration($model->name);
        }

        return $model;
    }
}
