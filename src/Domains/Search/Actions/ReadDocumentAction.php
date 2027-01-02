<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Domains\Search\Data\ReadDocumentData;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentReadActionEvent;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentReadingActionEvent;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentReadingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Search\Exceptions\PassageNotFoundException;
use RefactorCircus\Almanac\Domains\Search\Support\Citations;
use RefactorCircus\Almanac\Domains\Search\Support\Passage;
use RefactorCircus\Almanac\Domains\Search\Support\ReadDocumentResult;
use RefactorCircus\Almanac\Domains\Search\Support\ScopedQuery;
use RefactorCircus\Almanac\Domains\Search\Support\SearchSettings;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Widen context after a retrieval (AC 54): a chunk with up to 3 neighbours
 * either side, a page with up to 2 pages either side, or a section, as
 * passages in reading order. Reads go through ScopedQuery like searches, so
 * a document the actor may not read is not found.
 */
final class ReadDocumentAction extends Action
{
    /**
     * The most chunks one page or section read returns.
     */
    private const int MAX_CHUNKS = 500;

    private const int PAGES_AROUND = 2;

    public function __construct(
        private readonly SearchClient $client,
        private readonly AccessScope $scope,
        private readonly Library $library,
    ) {}

    /**
     * @param  string|null  $index  An index or alias other than `index.alias`.
     */
    protected function handle(ReadDocumentData $data, ?Authenticatable $actor = null, ?string $index = null): ReadDocumentResult
    {
        $started = hrtime(true);

        DocumentReadingActionEvent::dispatch($data, $actor);

        try {
            $collection = $data->collection !== null || $data->chunk === null ? $this->library->collection($data->collection)->key : null;
            $scope = new ScopedQuery($this->scope->for($actor), $collection);
            $index ??= ChunkWriter::alias();

            $chunks = match (true) {
                $data->chunk !== null => $this->chunk($index, $scope, $data->chunk, $data->before, $data->after),
                $data->page !== null => $this->sources($index, $scope->pages(
                    (string) $data->document,
                    max(1, $data->page - min($data->before, self::PAGES_AROUND)),
                    $data->page + min($data->after, self::PAGES_AROUND),
                )),
                $data->section !== null => $this->section($index, $scope, (string) $data->document, $data->section),
                default => throw ValidationException::withMessages(['page' => 'Name a chunk, a page or a section to read.']),
            };

            if ($chunks === []) {
                throw PassageNotFoundException::document((string) $data->document);
            }

            $passages = array_map(fn (array $chunk): Passage => Citations::passage($chunk), $chunks);
            $first = $passages[0];
        } catch (Throwable $exception) {
            DocumentReadingFailedActionEvent::dispatch($exception, $data, $actor);

            throw $exception;
        }

        DocumentReadActionEvent::dispatch(
            $data->searchId,
            $first->collection,
            $first->document,
            array_map(fn (Passage $passage): string => $passage->chunk, $passages),
            (int) ((hrtime(true) - $started) / 1_000_000),
            $actor,
        );

        return new ReadDocumentResult(
            searchId: $data->searchId,
            document: $first->document,
            title: $first->title,
            collection: $first->collection,
            fileUrl: $first->fileUrl,
            passages: $passages,
            includeBoxes: $data->includeBoxes ?? SearchSettings::includeBoxes(),
        );
    }

    /**
     * The chunk, then its neighbours of the same version.
     *
     * @return list<array<string, mixed>>
     */
    private function chunk(string $index, ScopedQuery $scope, string $key, int $before, int $after): array
    {
        $chunk = $this->sources($index, $scope->chunk($key), 1)[0] ?? null;

        if ($chunk === null) {
            throw PassageNotFoundException::chunk($key);
        }

        if ($before === 0 && $after === 0) {
            return [$chunk];
        }

        $ordinal = Citations::int($chunk, 'ordinal');
        $document = Citations::string($chunk, 'document');
        $version = Citations::string($chunk, 'version');

        return $this->sources($index, $scope->chunksOf($document, $version, max(0, $ordinal - $before), $ordinal + $after), $before + $after + 1);
    }

    /**
     * The chunks whose section path starts with the given one.
     *
     * @param  list<string>  $section
     * @return list<array<string, mixed>>
     */
    private function section(string $index, ScopedQuery $scope, string $slug, array $section): array
    {
        $chunks = $this->sources($index, $scope->section($slug, implode(' › ', $section)));

        return array_values(array_filter(
            $chunks,
            fn (array $chunk): bool => array_slice(Citations::section($chunk), 0, count($section)) === $section,
        ));
    }

    /**
     * The `_source` of every chunk the filters match, in reading order.
     *
     * @param  list<array<string, mixed>>  $filters
     * @return list<array<string, mixed>>
     */
    private function sources(string $index, array $filters, int $size = self::MAX_CHUNKS): array
    {
        $response = $this->client->search($index, [
            'query' => ['bool' => ['filter' => $filters]],
            'sort' => [['ordinal' => 'asc']],
            '_source' => Citations::CHUNK_FIELDS,
            'size' => $size,
        ]);

        $hits = $response['hits']['hits'] ?? [];
        $sources = [];

        foreach (is_array($hits) ? $hits : [] as $hit) {
            if (is_array($hit) && is_array($hit['_source'] ?? null)) {
                $sources[] = $hit['_source'];
            }
        }

        return $sources;
    }
}
