<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Testing\Arch;

const ALMANAC_DOMAINS = __DIR__.'/../src/Domains';

/**
 * Every PHP file under src/ (and, when asked, the migrations).
 *
 * @return list<string>
 */
function almanacSourceFiles(bool $withMigrations = false): array
{
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../src', FilesystemIterator::SKIP_DOTS)) as $file) {
        if (str_ends_with((string) $file, '.php')) {
            $files[] = (string) $file;
        }
    }

    return $withMigrations ? [...$files, ...((array) glob(__DIR__.'/../database/migrations/*.php'))] : $files;
}

arch()->preset()->php();

arch()->preset()->security();

arch('it will not use dd(), ddd(), env(), or exit()')
    ->expect(['dd', 'ddd', 'env', 'exit'])
    ->each->not->toBeUsed();

arch('the package source declares strict types')
    ->expect('RefactorCircus\Almanac')
    ->toUseStrictTypes();

arch()->preset()->refactorCircus();

arch('nothing uses Scramble, which only the workbench configures')
    ->expect('RefactorCircus\Almanac')
    ->not->toUse('Dedoc\Scramble');

arch('nothing guards a suite class with class_exists or interface_exists')
    ->expect(fn (): array => array_values(array_filter(
        almanacSourceFiles(),
        fn (string $path): bool => preg_match('/(class|interface)_exists\(/', (string) file_get_contents($path)) === 1,
    )))
    ->toBeEmpty();

arch('actions are final classes')
    ->expect(Arch::domainNamespaces('RefactorCircus\Almanac', ALMANAC_DOMAINS, 'Actions'))
    ->classes()
    ->toBeFinal();

arch('actions take their input as Data objects, not arrays')
    ->expect(fn (): array => array_values(array_filter(
        array_map(function (string $action): ?string {
            foreach ((new ReflectionMethod($action, 'handle'))->getParameters() as $parameter) {
                $type = $parameter->getType();

                if ($type instanceof ReflectionNamedType && $type->getName() === 'array' && in_array($parameter->getName(), ['data', 'filters', 'input', 'attributes', 'values'], true)) {
                    return $action.'::handle($'.$parameter->getName().')';
                }
            }

            return null;
        }, Arch::domainClasses('RefactorCircus\Almanac', ALMANAC_DOMAINS, 'Actions')),
    )))
    ->toBeEmpty();

arch('action input validates itself')
    ->expect(fn (): array => Arch::dataWithoutRules(Arch::domainClasses('RefactorCircus\Almanac', ALMANAC_DOMAINS, 'Data')))
    ->toBeEmpty();

arch('every action dispatches a starting and a finished event')
    ->expect(fn (): array => Arch::actionEventGaps(ALMANAC_DOMAINS.'/*/Actions/*.php'))
    ->toBeEmpty();

/**
 * ExportMarkdownAction writes and deletes files on a disk, not rows, so a
 * database transaction would guard nothing.
 */
arch('actions write inside a transaction')
    ->expect(fn (): array => array_values(array_diff(
        Arch::writesOutsideTransactions(ALMANAC_DOMAINS.'/*/Actions/*.php'),
        ['ExportMarkdownAction'],
    )))
    ->toBeEmpty();

arch('every model fires an event for every lifecycle hook')
    ->expect(fn (): array => Arch::modelEventGaps(Arch::domainClasses('RefactorCircus\\Almanac', ALMANAC_DOMAINS, 'Models')))
    ->toBeEmpty();

arch('requests validate once, with the Data rules, and build from what they validated')
    ->expect(fn (): array => array_values(array_filter(
        [...(array) glob(ALMANAC_DOMAINS.'/*/Http/Requests/*.php'), ...(array) glob(ALMANAC_DOMAINS.'/*/Mcp/Requests/*.php')],
        fn (string $path): bool => str_contains((string) file_get_contents($path), 'Data::from('),
    )))
    ->toBeEmpty();

arch('every model has a policy in almanac.policies')
    ->expect(fn (): array => Arch::modelsWithoutPolicies(
        Arch::domainClasses('RefactorCircus\\Almanac', ALMANAC_DOMAINS, 'Models'),
        (require __DIR__.'/../config/almanac.php')['policies'],
    ))
    ->toBeEmpty();

arch('tables are named through Tables, never as literals')
    ->expect(fn (): array => Arch::literalTableNames(
        array_values(array_filter(almanacSourceFiles(true), fn (string $path): bool => ! str_ends_with(str_replace('\\', '/', $path), 'Support/Tables.php'))),
        array_values(Tables::DEFAULTS),
    ))
    ->toBeEmpty();

arch('Elasticsearch is reached only through the SearchClient adapter')
    ->expect('RefactorCircus\Almanac')
    ->not->toUse(['Elastic\Elasticsearch', 'RefactorCircus\Stretch'])
    ->ignoring([
        'RefactorCircus\Almanac\Domains\Index\Services\StretchSearchClient',
        'RefactorCircus\Almanac\Domains\Index\Services\StretchInferenceWarmer',
        'RefactorCircus\Almanac\Domains\Search\Support\RetrieverBody',
    ]);

arch('the retriever body only builds with Stretch, never sends')
    ->expect('RefactorCircus\Almanac\Domains\Search\Support\RetrieverBody')
    ->not->toUse(['Elastic\Elasticsearch', 'RefactorCircus\Stretch\Stretch', 'RefactorCircus\Stretch\Facades', 'RefactorCircus\Stretch\Domains\Connection']);

arch('Tarmac is reached only through its facade, its models, its settled event and its fake parser types')
    ->expect(fn (): array => array_values(array_filter(almanacSourceFiles(), function (string $path): bool {
        preg_match_all('/^use (RefactorCircus\\\\Tarmac\\\\[\w\\\\]+)( as \w+)?;$/m', (string) file_get_contents($path), $imports);

        return array_filter($imports[1], fn (string $import): bool => $import !== 'RefactorCircus\Tarmac\Facades\Tarmac'
            && ! preg_match('/^RefactorCircus\\\\Tarmac\\\\Domains\\\\\w+\\\\(Models|Enums)\\\\/', $import)
            && $import !== 'RefactorCircus\Tarmac\Domains\Parse\Events\ParseSettledActionEvent'
            // The types of the facade's own fakeParser(), which Almanac::fakeParser() passes on.
            && ! in_array($import, ['RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument', 'RefactorCircus\Tarmac\Domains\Parse\Testing\FakeParser'], true)) !== [];
    })))
    ->toBeEmpty();

arch('only ScopedQuery builds retrieval filters')
    ->expect(fn (): array => array_values(array_filter(
        glob(ALMANAC_DOMAINS.'/*/{Actions,Support,Services}/*.php', GLOB_BRACE) ?: [],
        fn (string $path): bool => ! str_ends_with($path, 'ScopedQuery.php')
            && ! str_ends_with($path, 'AccessFilter.php')
            && preg_match("/'term(s)?' => \['(visibility|principals|collection)'/", (string) file_get_contents($path)) === 1,
    )))
    ->toBeEmpty();
