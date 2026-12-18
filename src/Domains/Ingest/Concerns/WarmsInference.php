<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Concerns;

use DateTimeImmutable;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Index\Exceptions\InferenceNotReadyException;
use RefactorCircus\Almanac\Domains\Ingest\Actions\WarmInferenceAction;

/**
 * For flows (AC 31): before anything is written, warm every inference
 * endpoint the pipeline writes with, retrying `warm.attempts` times
 * `warm.wait_seconds` apart (a sleeping run costs nothing), then fail the
 * run before any write. Call it only when something will be written.
 */
trait WarmsInference
{
    protected function warmInference(): void
    {
        /** @var array{attempts: int, wait: int} $warm */
        $warm = $this->sideEffect('warm-settings', fn (): array => [
            'attempts' => max(1, self::warmSetting('attempts', 10)),
            'wait' => self::warmSetting('wait_seconds', 30),
        ]);
        $cold = [];

        for ($attempt = 1; $attempt <= $warm['attempts']; $attempt++) {
            /** @var array{ready: bool, endpoints: array<string, bool>} $result */
            $result = $this->action(WarmInferenceAction::class)->run();

            if ($result['ready']) {
                return;
            }

            $cold = array_keys(array_filter($result['endpoints'], fn (bool $ready): bool => ! $ready));

            if ($attempt < $warm['attempts'] && $warm['wait'] > 0) {
                /** @var string $wake */
                $wake = $this->sideEffect("warm-wake-{$attempt}", fn (): string => Carbon::now()->addSeconds($warm['wait'])->toIso8601String());

                $this->sleepUntil(new DateTimeImmutable($wake));
            }
        }

        throw InferenceNotReadyException::afterAttempts(implode(', ', $cold), $warm['attempts']);
    }

    private static function warmSetting(string $key, int $default): int
    {
        $value = config('almanac.warm.'.$key);

        return is_numeric($value) && (int) $value >= 0 ? (int) $value : $default;
    }
}
