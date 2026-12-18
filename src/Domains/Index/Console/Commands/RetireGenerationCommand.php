<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Actions\RetireGenerationAction;

/**
 * Retire a generation, deleting its index only with --delete (AC 43).
 */
final class RetireGenerationCommand extends Command
{
    protected $signature = 'almanac:index:retire
        {generation : The generation name or uuid}
        {--delete : Also delete the index}';

    protected $description = 'Retire an Almanac index generation';

    public function handle(RetireGenerationAction $retire): int
    {
        $generation = GenerationArgument::find((string) $this->argument('generation'));

        if ($generation === null) {
            $this->components->error('No such generation.');

            return self::FAILURE;
        }

        try {
            $retire->execute($generation, (bool) $this->option('delete'));
        } catch (ValidationException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Retired [{$generation->name}]".($this->option('delete') ? ' and deleted its index.' : '.'));

        return self::SUCCESS;
    }
}
