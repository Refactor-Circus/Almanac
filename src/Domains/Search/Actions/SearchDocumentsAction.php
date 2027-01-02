<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Library\Support\Field;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentsSearchedActionEvent;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentsSearchingActionEvent;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentsSearchingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Search\Services\SearchRequestResolver;
use RefactorCircus\Almanac\Domains\Search\Support\AccessFilter;
use RefactorCircus\Almanac\Domains\Search\Support\Citations;
use RefactorCircus\Almanac\Domains\Search\Support\DocumentResult;
use RefactorCircus\Almanac\Domains\Search\Support\Facets;
use RefactorCircus\Almanac\Domains\Search\Support\Passage;
use RefactorCircus\Almanac\Domains\Search\Support\RerankFallback;
use RefactorCircus\Almanac\Domains\Search\Support\RetrieverBody;
use RefactorCircus\Almanac\Domains\Search\Support\ScopedQuery;
use RefactorCircus\Almanac\Domains\Search\Support\SearchDocumentsResult;
use RefactorCircus\Almanac\Domains\Search\Support\SearchRequest;
use RefactorCircus\Almanac\Domains\Search\Support\SearchSettings;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Ranked documents of a collection (AC 45-52): the first-stage retriever
 * (lexical, semantic, hybrid or linear, optionally reranked) collapsed on
 * `document` with each document's best chunks, and facet counts in a second
 * body of the same `_msearch`. Without a query it is the facet listing: no
 * semantic call and no results. Every filter is ScopedQuery's, so the actor
 * never sees, or counts, a document they cannot read.
 */
final class SearchDocumentsAction extends Action
{
    private const string INNER_HITS = 'best_chunks';

    public function __construct(
        private readonly SearchClient $client,
        private readonly SearchRequestResolver $resolver,
        private readonly AccessScope $scope,
        private readonly Library $library,
    ) {}

    /**
     * @param  string|null  $index  An index or alias other than `index.alias` (eval runs).
     * @param  AccessFilter|null  $access  What the caller may read, when not the actor's scope (eval runs).
     */
    protected function handle(SearchDocumentsData $data, ?Authenticatable $actor = null, ?string $index = null, ?AccessFilter $access = null): SearchDocumentsResult
    {
        $started = hrtime(true);
        $searchId = strtolower((string) Str::ulid());
        $includeQuery = SearchSettings::eventsIncludeQuery();

        $announced = [$searchId, $data->collection, $includeQuery ? $data->query : null, $actor];

        DocumentsSearchingActionEvent::dispatch(...$announced);

        try {
            $request = $this->resolver->resolve($this->resolver->preprocess($data), $data);
            $size = min($data->size ?? SearchSettings::defaultSize(), SearchSettings::maxSize());

            if ($request->query !== null && $data->page * $size > $request->window()) {
                throw ValidationException::withMessages(['page' => "Results stop at {$request->window()}; page {$data->page} of {$size} lies beyond them. Narrow the search instead."]);
            }

            $scope = new ScopedQuery($access ?? $this->scope->for($actor), $request->collection->key);
            $fields = $this->library->fieldsOf($request->collection);
            $index ??= ChunkWriter::alias();

            [[$hits, $facetResponse], $request, $rerankFailed] = RerankFallback::run(
                $request,
                fn (SearchRequest $request): array => $this->send($index, $request, $scope, $fields, $data->page, $size),
            );

            $results = array_map(fn (array $hit): DocumentResult => $this->result($hit, $fields), $hits);
            $facets = Facets::read($fields, $facetResponse);
            $mode = $request->query === null ? null : $request->mode->value;
        } catch (Throwable $exception) {
            DocumentsSearchingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        DocumentsSearchedActionEvent::dispatch(
            $searchId,
            $request->collection->key,
            $mode ?? 'listing',
            $request->rerank,
            $includeQuery ? $request->query : null,
            $request->filterValues(),
            count($results),
            array_map(fn (DocumentResult $result): string => $result->document, $results),
            array_merge(...array_map(fn (DocumentResult $result): array => array_map(fn (Passage $passage): string => $passage->chunk, $result->passages), $results)),
            (int) ((hrtime(true) - $started) / 1_000_000),
            $actor,
        );

        return new SearchDocumentsResult(
            searchId: $searchId,
            collection: $request->collection->key,
            results: $results,
            facets: $facets['facets'],
            truncatedFacets: $facets['truncated'],
            mode: $mode,
            reranked: $request->rerank,
            rerankFailed: $rerankFailed,
            includeBoxes: $request->includeBoxes,
            page: $data->page,
            size: $size,
            interpreted: $request->interpreted,
        );
    }

    /**
     * The ranked body and the facet body in one `_msearch` (one `_search`
     * when there is only one of them).
     *
     * @param  array<string, Field>  $fields
     * @return array{0: list<array<string, mixed>>, 1: array<string, mixed>|null}
     */
    private function send(string $index, SearchRequest $request, ScopedQuery $scope, array $fields, int $page, int $size): array
    {
        $facets = Facets::body($request, $scope, $fields);

        if ($request->query === null) {
            return [[], $facets === null ? null : $this->client->search($index, $facets)];
        }

        $body = $this->body($request, $scope, $fields, $page, $size);

        if ($facets === null) {
            return [self::hits($this->client->search($index, $body)), null];
        }

        [$ranked, $counted] = $this->client->msearch($index, [$body, $facets]) + [[], []];

        return [self::hits($ranked), $counted];
    }

    /**
     * @param  array<string, Field>  $fields
     * @return array<string, mixed>
     */
    private function body(SearchRequest $request, ScopedQuery $scope, array $fields, int $page, int $size): array
    {
        $innerHits = [
            'name' => self::INNER_HITS,
            'size' => SearchSettings::chunksPerResult(),
            'sort' => [['_score' => 'desc']],
            '_source' => ['chunk', 'passage', 'body_offset', 'section', 'kind', 'ordinal', 'page_start', 'page_end', 'token_count', 'blocks'],
        ];

        if ($request->highlight) {
            $innerHits['highlight'] = RetrieverBody::highlight();
        }

        return [
            'retriever' => RetrieverBody::for($request, $scope->search($request)),
            'collapse' => ['field' => 'document', 'inner_hits' => $innerHits],
            '_source' => ['document', 'slug', 'title', 'collection', 'file_url', 'version', 'updated_at', ...array_values(array_map(fn (Field $field): string => $field->field, $fields))],
            'from' => ($page - 1) * $size,
            'size' => $size,
        ];
    }

    /**
     * @param  array<string, mixed>  $hit
     * @param  array<string, Field>  $fields
     */
    private function result(array $hit, array $fields): DocumentResult
    {
        $source = is_array($hit['_source'] ?? null) ? $hit['_source'] : [];
        $inner = $hit['inner_hits'][self::INNER_HITS]['hits']['hits'] ?? [];
        $passages = [];
        $owners = [];
        $terms = [];

        foreach (is_array($inner) ? $inner : [] as $chunk) {
            if (is_array($chunk) && is_array($chunk['_source'] ?? null)) {
                $passages[] = Citations::passage($chunk['_source'], $source, self::score($chunk), isset($chunk['highlight']) ? Citations::highlights($chunk) : null);
            }
        }

        foreach ($fields as $key => $field) {
            $values = $source[$field->field] ?? [];
            $values = array_values(array_map(strval(...), array_filter(is_array($values) ? $values : [$values], is_scalar(...))));

            if ($field->isOwner) {
                $owners[$key] = $values;
            } else {
                $terms[$key] = $values;
            }
        }

        $updatedAt = Citations::string($source, 'updated_at');
        $fileUrl = Citations::string($source, 'file_url');

        return new DocumentResult(
            document: Citations::string($source, 'slug'),
            title: Citations::string($source, 'title'),
            collection: Citations::string($source, 'collection'),
            fileUrl: $fileUrl === '' ? null : $fileUrl,
            score: self::score($hit) ?? 0.0,
            owners: $owners,
            terms: $terms,
            updatedAt: $updatedAt === '' ? null : $updatedAt,
            passages: $passages,
        );
    }

    /**
     * @param  array<string, mixed>  $response
     * @return list<array<string, mixed>>
     */
    private static function hits(array $response): array
    {
        $hits = $response['hits']['hits'] ?? [];

        return array_values(array_filter(is_array($hits) ? $hits : [], is_array(...)));
    }

    /**
     * @param  array<string, mixed>  $hit
     */
    private static function score(array $hit): ?float
    {
        return is_numeric($hit['_score'] ?? null) ? round((float) $hit['_score'], 6) : null;
    }
}
