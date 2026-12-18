<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;

/**
 * Load a synonym set from a Solr-format file, one rule per line (AC 38).
 * Edits apply at search time without a reindex.
 */
final class PutSynonymsCommand extends Command
{
    protected $signature = 'almanac:synonyms:put {set : The synonym set id} {file : A file of rules, one per line}';

    protected $description = 'Load an Almanac synonym set';

    public function handle(SearchClient $client): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file) || ! is_readable($file)) {
            $this->components->error("Cannot read [{$file}].");

            return self::FAILURE;
        }

        $rules = [];

        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);

            if ($line !== '' && ! str_starts_with($line, '#')) {
                $rules[] = ['id' => 'r'.(count($rules) + 1), 'synonyms' => $line];
            }
        }

        $client->putSynonyms((string) $this->argument('set'), $rules);

        $this->components->info('Loaded '.count($rules).' rules into ['.$this->argument('set').'].');

        return self::SUCCESS;
    }
}
