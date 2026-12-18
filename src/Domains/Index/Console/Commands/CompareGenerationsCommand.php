<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Almanac\Domains\Index\Actions\CompareGenerationsAction;
use RefactorCircus\Almanac\Domains\Index\Data\CompareGenerationsData;

/**
 * Compare two indexes on a sample of documents (AC 42).
 */
final class CompareGenerationsCommand extends Command
{
    protected $signature = 'almanac:index:compare
        {from : An index or alias name}
        {to : An index or alias name}
        {--collection= : Sample one collection}
        {--sample=50 : Documents to sample}
        {--seed= : A seed, to repeat a sample}
        {--key-field=document : The index field holding the document key (document or slug)}
        {--coverage-only : Report only missing and extra documents}';

    protected $description = 'Compare two Almanac indexes on a sample of documents';

    public function handle(CompareGenerationsAction $compare): int
    {
        $data = CompareGenerationsData::from(array_filter([
            'from' => $this->argument('from'),
            'to' => $this->argument('to'),
            'collection' => $this->option('collection'),
            'sample' => (int) $this->option('sample'),
            'seed' => is_numeric($this->option('seed')) ? (int) $this->option('seed') : null,
            'key_field' => $this->option('key-field'),
            'coverage_only' => (bool) $this->option('coverage-only'),
        ], fn (mixed $value): bool => $value !== null));

        /** @var array{summary: array<string, int>, documents: list<array{key: string, slug: string, status: string, from: int, to: int}>, truncated: bool} $result */
        $result = $compare->execute($data);

        $this->table(['Document', 'Status', 'From', 'To'], array_map(
            fn (array $row): array => [$row['slug'], $row['status'], $row['from'], $row['to']],
            array_values(array_filter($result['documents'], fn (array $row): bool => $row['status'] !== 'match')),
        ));

        foreach ($result['summary'] as $status => $count) {
            $this->line("{$status}: {$count}");
        }

        if ($result['truncated']) {
            $this->components->warn('The sample hit the 10,000-hit limit; lower --sample.');
        }

        return self::SUCCESS;
    }
}
