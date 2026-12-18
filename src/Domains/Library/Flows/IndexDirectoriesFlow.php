<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Flows;

use RefactorCircus\Almanac\Domains\Ingest\Concerns\StandsAsideFromOlderRuns;
use RefactorCircus\Almanac\Domains\Ingest\Support\ImportWindow;
use RefactorCircus\Almanac\Domains\Library\Enums\CollectionKind;
use RefactorCircus\Almanac\Domains\Library\Flows\Steps\IndexDirectory;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;
use RefactorCircus\Impex\Domains\Flow\Support\Flow;

/**
 * `almanac:index-directories` (AC 66): every directory collection, files
 * modified in the window. It stands aside from older runs of itself only.
 */
final class IndexDirectoriesFlow extends Flow
{
    use StandsAsideFromOlderRuns;

    public const string SLUG = 'almanac:index-directories';

    /**
     * @return array<string, mixed>
     */
    public function handle(?string $since = null, bool $initial = false): array
    {
        if ($this->standAside(self::SLUG, $initial)) {
            return ['skipped' => true];
        }

        $run = (string) $this->context()->run->getKey();

        /** @var string|null $window */
        $window = $this->sideEffect('window', fn (): ?string => app(ImportWindow::class)->since(self::SLUG, $since, $initial, $run)?->toIso8601String());

        /** @var list<string> $collections */
        $collections = $this->sideEffect('collections', fn (): array => array_values(array_map(
            fn (Collection $collection): string => $collection->key,
            array_filter(app(Library::class)->collections(), fn (Collection $collection): bool => $collection->kind === CollectionKind::Directory),
        )));

        $results = [];

        foreach ($collections as $collection) {
            $results[$collection] = $this->action(IndexDirectory::class, $collection, $window)->run();
        }

        return ['since' => $window, 'collections' => $results];
    }
}
