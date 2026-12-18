<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Almanac\Domains\Library\Actions\ExportMarkdownAction;
use RefactorCircus\Almanac\Domains\Library\Data\ExportMarkdownData;

/**
 * Export a collection as Markdown files (AC 68).
 */
final class ExportMarkdownCommand extends Command
{
    protected $signature = 'almanac:export-markdown {collection} {--disk=local} {--prefix=} {--since=}';

    protected $description = 'Export an Almanac collection as Markdown files';

    public function handle(ExportMarkdownAction $export): int
    {
        /** @var array{written: int, removed: int} $result */
        $result = $export->execute(ExportMarkdownData::from(array_filter([
            'collection' => $this->argument('collection'),
            'disk' => $this->option('disk'),
            'prefix' => $this->option('prefix') ?? (string) $this->argument('collection'),
            'since' => $this->option('since'),
        ], fn (mixed $value): bool => $value !== null)));

        $this->components->info("Wrote {$result['written']} files, removed {$result['removed']}.");

        return self::SUCCESS;
    }
}
