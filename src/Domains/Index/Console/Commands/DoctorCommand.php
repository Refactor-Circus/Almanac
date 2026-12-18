<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Almanac\Domains\Index\Services\Doctor;

/**
 * Check the cluster against the config, without writing (AC 5).
 */
final class DoctorCommand extends Command
{
    protected $signature = 'almanac:doctor';

    protected $description = 'Check the Elasticsearch cluster, inference endpoints and generations Almanac uses';

    public function handle(Doctor $doctor): int
    {
        $checks = $doctor->run();

        foreach ($checks as $check) {
            $line = "{$check['check']}: {$check['message']}";

            match ($check['status']) {
                'ok' => $this->components->info($line),
                'warn' => $this->components->warn($line),
                default => $this->components->error($line),
            };
        }

        return array_filter($checks, fn (array $check): bool => $check['status'] === 'fail') === [] ? self::SUCCESS : self::FAILURE;
    }
}
