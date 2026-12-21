<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Search\Support\AccessFilter;

/**
 * Print the body of an Elasticsearch create-API-key request whose role
 * descriptor reads only what one audience may read (AC 55): defence in
 * depth for hosts that give each audience its own read key, Dromedary's
 * included. The document-level-security query is the same access clause
 * every Almanac request carries. Almanac calls no security API itself.
 */
final class ApiKeyRoleCommand extends Command
{
    protected $signature = 'almanac:index:api-key
        {audience : public, or internal (public and internal documents)}
        {--principal=* : Principal tokens whose restricted documents the key also reads}';

    protected $description = 'Print an Elasticsearch API key role descriptor limited to one audience';

    public function handle(): int
    {
        $audience = (string) $this->argument('audience');

        $visibilities = match ($audience) {
            'public' => [DocumentVisibility::Public],
            'internal' => [DocumentVisibility::Public, DocumentVisibility::Internal],
            default => null,
        };

        if ($visibilities === null) {
            $this->components->error("Unknown audience [{$audience}]: use public or internal.");

            return self::FAILURE;
        }

        /** @var list<string> $principals */
        $principals = array_values(array_filter(array_map('strval', (array) $this->option('principal')), fn (string $principal): bool => $principal !== ''));
        $alias = (string) config('almanac.index.alias');
        $role = "almanac-{$audience}";

        $body = [
            'name' => $role,
            'role_descriptors' => [
                $role => [
                    'cluster' => [],
                    'indices' => [[
                        'names' => [$alias, "{$alias}-*"],
                        'privileges' => ['read', 'view_index_metadata'],
                        'query' => (new AccessFilter($visibilities, $principals))->clause(),
                    ]],
                ],
            ],
        ];

        $this->line((string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
