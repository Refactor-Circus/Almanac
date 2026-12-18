<?php

declare(strict_types=1);

/**
 * The config file read fresh, with the given environment.
 *
 * @param  array<string, string>  $env
 * @return array<string, mixed>
 */
function almanacConfig(array $env = []): array
{
    $previous = [];

    foreach ($env as $key => $value) {
        $previous[$key] = getenv($key);
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    try {
        return require dirname(__DIR__, 2).'/config/almanac.php';
    } finally {
        foreach ($previous as $key => $value) {
            $value === false ? putenv($key) : putenv("{$key}={$value}");
            unset($_ENV[$key], $_SERVER[$key]);
        }
    }
}

it('lands dormant, with safe defaults', function (): void {
    $config = almanacConfig();

    expect($config['collections'])->toBe([])
        ->and($config['sources'])->toBe([])
        ->and($config['schedule']['enabled'])->toBeFalse()
        ->and($config['search']['guests'])->toBeFalse()
        ->and($config['search']['mode'])->toBe('hybrid')
        ->and($config['search']['rerank']['enabled'])->toBeFalse()
        ->and($config['lifecycle']['require_eval'])->toBeTrue()
        ->and($config['index']['inference']['semantic']['id'])->toBeNull()
        ->and($config['fetch']['allowed_hosts'])->toBe([])
        ->and($config['search']['events']['include_query'])->toBeTrue()
        ->and($config['chunking'])->toMatchArray(['target_tokens' => 350, 'max_tokens' => 512, 'overlap_tokens' => 50, 'split_level' => 2])
        ->and($config['routes']['middleware'])->toContain('auth:api');
});

it('reads every integration flag strictly, with its env override', function (string $env, array $path, bool $default): void {
    $read = fn (array $config): mixed => array_reduce($path, fn (mixed $carry, string $key): mixed => $carry[$key], $config);

    $production = ['APP_ENV' => 'production'];

    expect($read(almanacConfig($production)))->toBe($default)
        ->and($read(almanacConfig([...$production, $env => $default ? 'false' : 'true'])))->toBe(! $default)
        ->and($read(almanacConfig([...$production, $env => 'nonsense'])))->toBeFalse();
})->with([
    'routes' => ['ALMANAC_ROUTES_ENABLED', ['routes', 'enabled'], true],
    'web mcp' => ['ALMANAC_MCP_WEB_ENABLED', ['mcp', 'web', 'enabled'], true],
    'local mcp' => ['ALMANAC_MCP_LOCAL_ENABLED', ['mcp', 'local', 'enabled'], false],
    'audit' => ['ALMANAC_AUDIT_ENABLED', ['audit', 'enabled'], true],
    'cortex' => ['ALMANAC_CORTEX_ENABLED', ['cortex', 'enabled'], true],
    'schedule' => ['ALMANAC_SCHEDULED', ['schedule', 'enabled'], false],
    'guests' => ['ALMANAC_GUESTS', ['search', 'guests'], false],
    'rerank' => ['ALMANAC_RERANK_ENABLED', ['search', 'rerank', 'enabled'], false],
    'query in events' => ['ALMANAC_EVENTS_INCLUDE_QUERY', ['search', 'events', 'include_query'], true],
]);

it('serves the local MCP server only in the local environment', function (): void {
    expect(almanacConfig(['APP_ENV' => 'local'])['mcp']['local']['enabled'])->toBeTrue()
        ->and(almanacConfig(['APP_ENV' => 'production'])['mcp']['local']['enabled'])->toBeFalse();
});
