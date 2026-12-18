<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Console\Commands;

use Illuminate\Console\Command;

class AlmanacCommand extends Command
{
    /**
     * The command signature.
     */
    protected $signature = 'almanac:placeholder';

    /**
     * The command description.
     */
    protected $description = 'Placeholder Artisan command shipped by the package almanac.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->line('Almanac placeholder command executed.');

        return self::SUCCESS;
    }
}
