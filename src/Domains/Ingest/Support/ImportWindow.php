<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use RefactorCircus\Impex\Domains\Run\Enums\RunStatus;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Impex\Impex;

/**
 * Where an import run starts reading (AC 30, Q6): an explicit `since`
 * wins; `initial` reads everything (null); otherwise the start of the
 * slug's last completed run that was not skipped, minus
 * `window.overlap_minutes`; with no such run, everything (null).
 */
final class ImportWindow
{
    /**
     * Completed runs looked at for one that was not skipped.
     */
    private const int LOOKBACK = 50;

    public function __construct(
        private readonly Impex $impex,
        private readonly Repository $config,
    ) {}

    public function since(string $slug, ?string $since = null, bool $initial = false, ?string $exceptRun = null): ?CarbonInterface
    {
        if ($since !== null && $since !== '') {
            return Carbon::parse($since);
        }

        if ($initial) {
            return null;
        }

        $runs = RunModel::query()
            ->where('flow', $slug)
            ->where('status', RunStatus::Completed->value)
            ->when($exceptRun !== null, fn (Builder $query) => $query->whereKeyNot($exceptRun))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->limit(self::LOOKBACK)
            ->get();

        foreach ($runs as $run) {
            if (self::skipped($this->impex->result($run))) {
                continue;
            }

            $start = $run->started_at ?? $run->created_at;

            return $start?->copy()->subMinutes($this->overlapMinutes());
        }

        return null;
    }

    /**
     * Whether a flow result says the run stood aside.
     */
    public static function skipped(mixed $result): bool
    {
        return is_array($result) && ($result['skipped'] ?? false) === true;
    }

    private function overlapMinutes(): int
    {
        $minutes = $this->config->get('almanac.window.overlap_minutes');

        return is_numeric($minutes) && (int) $minutes >= 0 ? (int) $minutes : 10;
    }
}
