<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Index\Contracts\PointGate;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;

/**
 * The alias gate on eval runs (AC 40, 73): the target needs a run of every
 * eval set whose primary metric is at least the baseline's minus
 * `lifecycle.tolerance`, with at most `lifecycle.max_regressed_queries`
 * queries whose primary metric fell. The baseline is the live generation's
 * latest run, else the `--baseline` run; with neither, the first point is
 * allowed and logged.
 */
final class EvalPointGate implements PointGate
{
    public function refusal(IndexGenerationModel $target, ?IndexGenerationModel $live, ?string $baseline): ?string
    {
        $sets = EvalSetModel::query()->whereIn('collection', array_keys((array) config('almanac.collections', [])))->orderBy('slug')->get();
        $baselineRun = $baseline === null ? null : EvalRunModel::query()->where('uuid', $baseline)->first();

        if ($baseline !== null && $baselineRun === null) {
            return "No eval run [{$baseline}] exists to use as the baseline.";
        }

        if ($live === null && $baselineRun === null) {
            Log::info("Almanac: [{$target->name}] is the first generation behind [{$target->alias}]; pointed without an eval baseline.");

            return null;
        }

        if ($sets->isEmpty()) {
            return 'No eval set exists to gate the point. Import one (almanac:eval:import) and run it on both generations, or point with --force.';
        }

        foreach ($sets as $set) {
            $run = $this->latest($set, $target);

            if ($run === null) {
                return "[{$target->name}] has no run of the eval set [{$set->slug}]. Run: php artisan almanac:eval {$set->slug} --index={$target->name}";
            }

            $against = $live !== null ? $this->latest($set, $live) : ($baselineRun->eval_set_id === $set->id ? $baselineRun : null);

            if ($against === null) {
                if ($live !== null) {
                    return "The live generation [{$live->name}] has no run of the eval set [{$set->slug}] to compare with. Run: php artisan almanac:eval {$set->slug} --index={$live->name}";
                }

                continue;
            }

            $refusal = $this->compare($set, $run, $against);

            if ($refusal !== null) {
                return $refusal;
            }
        }

        return null;
    }

    private function compare(EvalSetModel $set, EvalRunModel $run, EvalRunModel $against): ?string
    {
        $metric = $set->primary_metric;
        $tolerance = is_numeric(config('almanac.lifecycle.tolerance')) ? (float) config('almanac.lifecycle.tolerance') : 0.0;
        $value = $run->metric($metric) ?? 0.0;
        $baseline = $against->metric($metric) ?? 0.0;

        if ($value < $baseline - $tolerance - 1e-9) {
            return sprintf('On [%s], %s is %.4f against %.4f (tolerance %.4f).', $set->slug, $metric, $value, $baseline, $tolerance);
        }

        $limit = config('almanac.lifecycle.max_regressed_queries');

        if (! is_numeric($limit)) {
            return null;
        }

        $regressed = 0;

        foreach ($run->queries as $key => $query) {
            $now = $query['metrics'][$metric] ?? null;
            $before = $against->queries[$key]['metrics'][$metric] ?? null;

            if (is_numeric($now) && is_numeric($before) && (float) $now < (float) $before - 1e-9) {
                $regressed++;
            }
        }

        return $regressed > (int) $limit
            ? sprintf('On [%s], %d queries regressed on %s (at most %d allowed).', $set->slug, $regressed, $metric, (int) $limit)
            : null;
    }

    private function latest(EvalSetModel $set, IndexGenerationModel $generation): ?EvalRunModel
    {
        return EvalRunModel::query()
            ->where('eval_set_id', $set->id)
            ->where(fn (Builder $query) => $query->where('generation_id', $generation->id)->orWhere('target', $generation->name))
            ->latest('id')
            ->first();
    }
}
