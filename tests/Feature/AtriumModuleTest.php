<?php

declare(strict_types=1);

/*
 * Almanac's Atrium module (AC 15): JavaScript built from atrium/ into the
 * committed dist/atrium/ and declared in composer.json's extra.atrium. The
 * build writes dist/atrium/build.json with the SHA-256 of the files it was
 * built from; this recomputes it as the Atrium SDK's preset does
 * (`hashInputs()`), so a source changed without a rebuild fails here with
 * no Node needed.
 */

function almanacModulePath(string $path = ''): string
{
    return dirname(__DIR__, 2).($path === '' ? '' : '/'.$path);
}

/**
 * A JSON file of the package, decoded.
 *
 * @return array<string, mixed>
 */
function almanacModuleJson(string $path): array
{
    /** @var array<string, mixed> $decoded */
    $decoded = json_decode((string) file_get_contents(almanacModulePath($path)), true, flags: JSON_THROW_ON_ERROR);

    return $decoded;
}

/**
 * The committed build's build.json.
 *
 * @return array{key: string, shared_api: string, root: string, inputs: list<string>, hash: string}
 */
function almanacModuleBuild(): array
{
    /** @var array{key: string, shared_api: string, root: string, inputs: list<string>, hash: string} $build */
    $build = almanacModuleJson('dist/atrium/build.json');

    return $build;
}

/**
 * The SHA-256 of `inputs` under `root`, as the preset's `hashInputs()` takes it:
 * each file (directories walked; node_modules, dist and dotfiles skipped) as
 * `{path}\0{sha256 of its content, CRLF as LF}\n`, sorted by path.
 *
 * @param  list<string>  $inputs
 */
function almanacModuleSourcesHash(string $root, array $inputs): string
{
    $files = [];

    $walk = function (string $path) use (&$walk, &$files, $root): void {
        $absolute = $root.'/'.$path;

        if (! file_exists($absolute)) {
            return;
        }

        if (is_dir($absolute)) {
            foreach (scandir($absolute) ?: [] as $entry) {
                if (! in_array($entry, ['node_modules', 'dist'], true) && ! str_starts_with($entry, '.')) {
                    $walk($path.'/'.$entry);
                }
            }

            return;
        }

        $files[] = $path;
    };

    foreach ($inputs as $input) {
        $walk(rtrim($input, '/'));
    }

    $files = array_values(array_unique($files));
    sort($files, SORT_STRING);

    $lines = array_map(
        fn (string $path): string => $path."\0".hash('sha256', str_replace("\r\n", "\n", (string) file_get_contents($root.'/'.$path)))."\n",
        $files,
    );

    return hash('sha256', implode('', $lines));
}

it('declares the built script and stylesheet in extra.atrium, and both are committed', function (): void {
    /** @var array{extra: array{atrium: array{key: string, scripts: list<string>, styles: list<string>}}} $composer */
    $composer = almanacModuleJson('composer.json');

    $atrium = $composer['extra']['atrium'];

    expect($atrium['key'])->toBe('almanac')
        ->and($atrium['scripts'])->toBe(['dist/atrium/atrium.js'])
        ->and($atrium['styles'])->toBe(['dist/atrium/atrium.css']);

    foreach ([...$atrium['scripts'], ...$atrium['styles']] as $file) {
        expect(almanacModulePath($file))->toBeFile()
            ->and(filesize(almanacModulePath($file)))->toBeGreaterThan(0);
    }
});

it('declares its Atrium integration in the committed manifest the build writes', function (): void {
    /** @var array{extra: array{atrium: array{integration?: string}}} $composer */
    $composer = almanacModuleJson('composer.json');

    $integration = $composer['extra']['atrium']['integration'] ?? null;

    expect($integration)->toBe('dist/atrium/integration.json')
        ->and(almanacModulePath((string) $integration))->toBeFile();

    /** @var array{key: string, version: int, screens: list<array{key: string}>, widgets: list<array{key: string}>, search_sources: list<array{key: string}>} $manifest */
    $manifest = almanacModuleJson((string) $integration);

    expect($manifest['key'])->toBe('almanac')
        ->and($manifest['version'])->toBe(1)
        ->and(array_column($manifest['screens'], 'key'))->toBe(['almanac.library', 'almanac.document', 'almanac.search', 'almanac.evals', 'almanac.generations'])
        ->and(array_column($manifest['widgets'], 'key'))->toBe(['almanac.library-overview', 'almanac.live-generation', 'almanac.latest-eval-run'])
        ->and(array_column($manifest['search_sources'], 'key'))->toBe(['almanac'])
        ->and($manifest)->toBe(almanacModuleJson('atrium/src/integration.json'));
});

it('was built for the almanac key and Atrium\'s shared API 2.0, from sources that include the TypeScript client', function (): void {
    $build = almanacModuleBuild();

    expect($build['key'])->toBe('almanac')
        ->and($build['shared_api'])->toBe('2.0')
        ->and(realpath(almanacModulePath('dist/atrium').'/'.$build['root']))->toBe(realpath(almanacModulePath('atrium')))
        ->and($build['inputs'])->toContain('src', '../client/src', 'package.json', 'vite.config.ts', 'pnpm-lock.yaml');
});

it('was built from the module\'s sources as they are now', function (): void {
    $build = almanacModuleBuild();
    $root = (string) realpath(almanacModulePath('dist/atrium').'/'.$build['root']);

    expect(almanacModuleSourcesHash($root, $build['inputs']))
        ->toBe($build['hash'], 'dist/atrium is older than its sources: run `pnpm install && pnpm build` in atrium/ and commit dist/atrium.');
});

it('pins the Atrium SDK as a development dependency of the module only, with a committed lockfile', function (): void {
    /** @var array{name: string, private: bool, devDependencies: array<string, string>, dependencies?: array<string, string>} $package */
    $package = almanacModuleJson('atrium/package.json');

    expect($package['name'])->toBe('@refactor-circus/almanac-atrium')
        ->and($package['private'])->toBeTrue()
        ->and($package)->not->toHaveKey('dependencies')
        ->and($package['devDependencies']['@refactor-circus/atrium'])->toMatch('~^(github:refactor-circus/atrium#[0-9a-f]{40}&path:ui/sdk|file:\.\./\.\./Atrium--[^/]+/ui/sdk)$~', 'A released Atrium commit, or the unreleased Atrium worktree during suite integration (switch to the released ref before pushing).')
        ->and(almanacModulePath('atrium/pnpm-lock.yaml'))->toBeFile();
});
