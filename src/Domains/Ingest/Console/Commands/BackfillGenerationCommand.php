<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Exceptions\PipelineChangedException;
use RefactorCircus\Almanac\Domains\Ingest\Flows\BackfillGenerationFlow;
use RefactorCircus\Impex\Impex;

/**
 * Start a backfill of a building generation from the stored chunks (AC 41).
 */
final class BackfillGenerationCommand extends Command
{
    protected $signature = 'almanac:index:backfill
        {generation : The generation name or uuid}
        {--rechunk : Re-chunk every version from its stored parse first}';

    protected $description = 'Fill a building Almanac index generation from the stored chunks';

    public function handle(Impex $impex): int
    {
        try {
            $generation = BackfillGenerationFlow::check((string) $this->argument('generation'));
        } catch (ValidationException|PipelineChangedException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $run = $impex->run(BackfillGenerationFlow::SLUG, [$generation->uuid, (bool) $this->option('rechunk')]);

        $this->components->info("Backfilling [{$generation->name}] in run [{$run->getKey()}] ({$run->refresh()->status->value}).");

        return self::SUCCESS;
    }
}
