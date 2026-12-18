<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Almanac\Domains\Index\Actions\CreateGenerationAction;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;

/**
 * Create a building generation from the configured pipeline (AC 36).
 */
final class CreateGenerationCommand extends Command
{
    protected $signature = 'almanac:index:create
        {--point : Point the alias at it when no generation is live (first install)}
        {--note= : A note kept on the generation}';

    protected $description = 'Create a new Almanac index generation';

    public function handle(CreateGenerationAction $create): int
    {
        $note = $this->option('note');

        /** @var IndexGenerationModel $generation */
        $generation = $create->execute(is_string($note) ? $note : null, (bool) $this->option('point'));

        $this->components->info("Created [{$generation->name}] ({$generation->status->value}).");

        if ($generation->status->value === 'building') {
            $this->line("Fill it with: php artisan almanac:index:backfill {$generation->name}");
        }

        return self::SUCCESS;
    }
}
