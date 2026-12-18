<?php

/**
 * Regenerates composer.local.json from composer.json, prepending a path
 * repository for every sibling package checkout (../<Repo>) ahead of the VCS
 * repositories so development installs symlink the local checkouts instead
 * of cloning git. Everything else is copied verbatim: the manifests must only
 * differ in where the custom packages are sourced from.
 *
 * Composer consults repositories in order, so a package with a local checkout
 * resolves from the path repository while anything without a sibling checkout
 * still falls back to its VCS repository.
 *
 * Use via the composer scripts, which point COMPOSER at the generated file:
 *
 *     composer local:install
 *     composer local:update
 *
 * composer.local.json and composer.local.lock are gitignored; the committed
 * composer.json (VCS-based) is what CI installs.
 *
 * An optional, gitignored composer.local.overrides.json points a package at
 * another checkout (a job worktree of an unreleased upstream change) and
 * pins its version. `link` limits the path repositories to the packages it
 * names (the others then install their tagged releases from VCS), for example:
 *
 *     {
 *         "link": ["Tarmac"],
 *         "paths": {"Tarmac": "../Tarmac--2026-12-18-1307-landingai-parser"},
 *         "versions": {"refactor-circus/tarmac": "0.3.x-dev"},
 *         "require": {"refactor-circus/tarmac": "0.3.x-dev"}
 *     }
 */
$root = dirname(__DIR__);

$manifest = json_decode(file_get_contents($root.'/composer.json'), flags: JSON_THROW_ON_ERROR);

$repositories = $manifest->repositories ?? [];

$overridesFile = $root.'/composer.local.overrides.json';
$overrides = is_file($overridesFile)
    ? json_decode(file_get_contents($overridesFile), true, flags: JSON_THROW_ON_ERROR)
    : [];

$paths = [];

foreach ($repositories as $repository) {
    if (($repository->type ?? null) !== 'vcs') {
        continue;
    }

    $name = basename($repository->url, '.git');

    if (isset($overrides['link']) && ! in_array($name, $overrides['link'], true)) {
        continue;
    }
    $relative = $overrides['paths'][$name] ?? '../'.$name;

    if (is_dir($root.'/'.$relative)) {
        $path = ['type' => 'path', 'url' => $relative];

        if (isset($overrides['paths'][$name]) && ($overrides['versions'] ?? []) !== []) {
            $path['options'] = ['versions' => $overrides['versions']];
        }

        $paths[] = $path;
    }
}

$manifest->repositories = [...$paths, ...$repositories];

foreach ($overrides['require'] ?? [] as $package => $constraint) {
    $manifest->require->{$package} = $constraint;
}

file_put_contents(
    $root.'/composer.local.json',
    json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL,
);

echo 'Regenerated composer.local.json ('.count($paths)." local path repositories)\n";
