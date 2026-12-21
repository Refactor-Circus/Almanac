<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Concerns;

use DateTimeImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RefactorCircus\Impex\Domains\Run\Enums\RunStatus;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;

/**
 * For flows (AC 29, Q6): a run stands aside while an older run of its own
 * slug is running, waiting, or pending for less than
 * `overlap.pending_minutes`. A scheduled run then skips (its caller returns
 * a `skipped` result, so the import window does not move); an `initial` run
 * waits `overlap.wait_minutes`, up to `overlap.max_waits` times, then runs
 * with a warning. Different slugs never block each other.
 *
 * Every read is recorded with `sideEffect()`, so a replay decides the same.
 */
trait StandsAsideFromOlderRuns
{
    /**
     * Whether this run must skip.
     */
    protected function standAside(string $slug, bool $initial = false): bool
    {
        /** @var array{pending: int, wait: int, waits: int} $overlap */
        $overlap = $this->sideEffect('overlap-settings', fn (): array => [
            'pending' => self::overlapSetting('pending_minutes', 60),
            'wait' => self::overlapSetting('wait_minutes', 5),
            'waits' => self::overlapSetting('max_waits', 6),
        ]);
        $run = $this->context()->run;

        for ($attempt = 0; ; $attempt++) {
            $older = $this->sideEffect("overlap-older-{$attempt}", fn (): int => self::olderRuns($slug, $run, $overlap['pending']));

            if ($older === 0) {
                return false;
            }

            if (! $initial) {
                return true;
            }

            if ($attempt >= $overlap['waits']) {
                $this->sideEffect('overlap-warning', function () use ($slug, $older, $overlap): bool {
                    Log::warning("Almanac: an initial [{$slug}] run waited {$overlap['waits']} times for {$older} older run(s) and is running beside them.");

                    return true;
                });

                return false;
            }

            /** @var string $wake */
            $wake = $this->sideEffect("overlap-wake-{$attempt}", fn (): string => Carbon::now()->addMinutes($overlap['wait'])->toIso8601String());

            $this->sleepUntil(new DateTimeImmutable($wake));
        }
    }

    /**
     * Older runs of the slug that are running, waiting, or recently pending.
     */
    private static function olderRuns(string $slug, RunModel $run, int $pendingMinutes): int
    {
        return RunModel::query()
            ->where('flow', $slug)
            ->whereKeyNot($run->getKey())
            ->where('id', '<', $run->getKey())
            ->where(fn ($query) => $query
                ->whereIn('status', [RunStatus::Running->value, RunStatus::Waiting->value])
                ->orWhere(fn ($query) => $query
                    ->where('status', RunStatus::Pending->value)
                    ->where('created_at', '>=', Carbon::now()->subMinutes($pendingMinutes))))
            ->count();
    }

    private static function overlapSetting(string $key, int $default): int
    {
        $value = config('almanac.overlap.'.$key);

        return is_numeric($value) && (int) $value >= 0 ? (int) $value : $default;
    }
}
