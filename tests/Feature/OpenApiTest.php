<?php

declare(strict_types=1);

use Dedoc\Scramble\ScrambleServiceProvider;
use Illuminate\Support\Facades\Artisan;
use Workbench\App\Providers\WorkbenchServiceProvider;

/**
 * Boots Scramble and the workbench provider, which holds the one Scramble
 * configuration `composer client:generate` and this test both read.
 */
trait ExportsAlmanacOpenApi
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            ScrambleServiceProvider::class,
            WorkbenchServiceProvider::class,
        ];
    }

    /**
     * Export with the package's own collections (none), as `composer
     * client:generate` does: the validation rules list the configured
     * collections, and the tests' library is not the package's.
     */
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('almanac.collections', []);
    }
}

uses(ExportsAlmanacOpenApi::class);

const ALMANAC_OPENAPI_REGENERATE = 'openapi.json is out of date: run `composer client:generate` and commit the result.';

/**
 * @return array<string, mixed>
 */
function committedAlmanacOpenApi(): array
{
    /** @var array<string, mixed> $document */
    $document = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/openapi.json'), true, flags: JSON_THROW_ON_ERROR);

    return $document;
}

it('commits the document a fresh export gives', function (): void {
    $path = (string) tempnam(sys_get_temp_dir(), 'almanac-openapi-');

    try {
        expect(Artisan::call('scramble:export', ['--path' => $path]))->toBe(0);

        /** @var array<string, mixed> $exported */
        $exported = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    } finally {
        @unlink($path);
    }

    expect($exported == committedAlmanacOpenApi())->toBeTrue(ALMANAC_OPENAPI_REGENERATE);
});

it('documents every route, with paths relative to the prefix', function (): void {
    $document = committedAlmanacOpenApi();
    $operations = 0;

    foreach ((array) $document['paths'] as $path => $methods) {
        expect($path)->not->toStartWith('/api');
        $operations += count(array_intersect(array_keys((array) $methods), ['get', 'post', 'put', 'patch', 'delete']));
    }

    // Almanac's 26 operations (AC 60) and the history, which Keen serves.
    expect($operations)->toBe(27)
        ->and(array_keys((array) $document['paths']))->toContain('/history', '/search', '/retrieve', '/documents/{document}/ingest', '/evals/{set}/judgments')
        ->and($document['info']['title'] ?? null)->toBe('Almanac')
        ->and(array_keys((array) $document['components']['schemas']))->toContain('CollectionResource', 'DocumentResource', 'DocumentChunkResource', 'IndexGenerationResource', 'EvalRunResource');
});
