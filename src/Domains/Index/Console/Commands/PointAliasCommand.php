<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Actions\PointAliasAction;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;

/**
 * Point the alias at a generation, behind the eval gate (AC 40).
 */
final class PointAliasCommand extends Command
{
    protected $signature = 'almanac:index:point
        {generation : The generation name or uuid}
        {--force : Point even when the eval gate refuses (logged)}
        {--baseline= : The eval run to beat when nothing is live}';

    protected $description = 'Point the Almanac alias at a generation';

    public function handle(PointAliasAction $point): int
    {
        $generation = GenerationArgument::find((string) $this->argument('generation'));

        if ($generation === null) {
            $this->components->error('No such generation.');

            return self::FAILURE;
        }

        $baseline = $this->option('baseline');

        try {
            /** @var IndexGenerationModel $generation */
            $generation = $point->execute($generation, (bool) $this->option('force'), is_string($baseline) ? $baseline : null);
        } catch (ValidationException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("[{$generation->alias}] now points at [{$generation->name}].");

        return self::SUCCESS;
    }
}
