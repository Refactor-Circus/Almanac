<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Domains\Search\Data\RetrievePassagesData;
use RefactorCircus\Almanac\Domains\Search\Enums\Expansion;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrieveFormat;
use RefactorCircus\Almanac\Domains\Search\Events\PassagesRetrievedActionEvent;
use RefactorCircus\Almanac\Domains\Search\Events\PassagesRetrievingActionEvent;
use RefactorCircus\Almanac\Domains\Search\Services\SearchRequestResolver;
use RefactorCircus\Almanac\Domains\Search\Support\AccessFilter;
use RefactorCircus\Almanac\Domains\Search\Support\Budget;
use RefactorCircus\Almanac\Domains\Search\Support\Citations;
use RefactorCircus\Almanac\Domains\Search\Support\Passage;
use RefactorCircus\Almanac\Domains\Search\Support\RerankFallback;
use RefactorCircus\Almanac\Domains\Search\Support\RetrievePassagesResult;
use RefactorCircus\Almanac\Domains\Search\Support\RetrieverBody;
use RefactorCircus\Almanac\Domains\Search\Support\ScopedQuery;
use RefactorCircus\Almanac\Domains\Search\Support\SearchRequest;
use RefactorCircus\Almanac\Domains\Search\Support\SearchSettings;
use RefactorCircus\Keystone\Actions\Action;

/**
 * The RAG entry point (AC 53, D-019): the top passages for a question, at
 * most `max_per_document` from one document, added in rank order until the
 * token budget would be exceeded, optionally expanded to their neighbours or
 * section (small-to-big) with overlapping text merged. It does not
 * collapse. Every request goes through ScopedQuery.
 */
final class RetrievePassagesAction extends Action
{
    /**
     * The most chunks a section expansion reads.
     */
    private const int SECTION_CHUNKS = 200;

    public function __construct(
        private readonly SearchClient $client,
        private readonly SearchRequestResolver $resolver,
        private readonly AccessScope $scope,
    ) {}

    /**
     * @param  string|null  $index  An index or alias other than `index.alias` (eval runs).
     * @param  AccessFilter|null  $access  What the caller may read, when not the actor's scope (eval runs).
     */
    protected function handle(RetrievePassagesData $data, ?Authenticatable $actor = null, ?string $index = null, ?AccessFilter $access = null): RetrievePassagesResult
    {
        $started = hrtime(true);
        $searchId = strtolower((string) Str::ulid());
        $includeQuery = SearchSettings::eventsIncludeQuery();

        PassagesRetrievingActionEvent::dispatch($searchId, $data->collection, $includeQuery ? $data->query : null, $actor);

        $input = $this->resolver->preprocess($data);
        $request = $this->resolver->resolve($input, $data);

        if ($request->query === null) {
            throw ValidationException::withMessages(['query' => 'Ask a question to retrieve passages for.']);
        }

        $topK = min($input->topK ?? SearchSettings::defaultK(), SearchSettings::maxK());
        $perDocument = $input->maxPerDocument ?? SearchSettings::maxPerDocument();
        $budget = new Budget(min($input->tokenBudget ?? SearchSettings::defaultTokenBudget(), SearchSettings::maxTokenBudget()));
        $scope = new ScopedQuery($access ?? $this->scope->for($actor), $request->collection->key);
        $index ??= ChunkWriter::alias();

        [$hits, $request, $rerankFailed] = RerankFallback::run(
            $request,
            fn (SearchRequest $request): array => self::hits($this->client->search($index, $this->body($request, $scope))),
        );

        $candidates = self::candidates($hits, $topK, $perDocument);
        $expansions = $this->expansions($index, $scope, $candidates, $input->expand);
        [$passages, $truncated] = self::assemble($candidates, $expansions, $budget, $request->highlight);
        $sources = self::sources($passages);

        PassagesRetrievedActionEvent::dispatch(
            $searchId,
            $request->collection->key,
            $request->mode->value,
            $request->rerank,
            $includeQuery ? $request->query : null,
            $request->filterValues(),
            count($passages),
            array_column($sources, 'document'),
            array_map(fn (Passage $passage): string => $passage->chunk, $passages),
            (int) ((hrtime(true) - $started) / 1_000_000),
            $actor,
        );

        return new RetrievePassagesResult(
            searchId: $searchId,
            collection: $request->collection->key,
            passages: $passages,
            sources: $sources,
            context: $input->format === RetrieveFormat::Context ? self::context($passages, $sources) : null,
            truncated: $truncated,
            mode: $request->mode->value,
            reranked: $request->rerank,
            rerankFailed: $rerankFailed,
            includeBoxes: $request->includeBoxes,
            interpreted: $request->interpreted,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function body(SearchRequest $request, ScopedQuery $scope): array
    {
        $body = [
            'retriever' => RetrieverBody::for($request, $scope->search($request)),
            '_source' => Citations::CHUNK_FIELDS,
            'size' => $request->window(),
        ];

        if ($request->highlight) {
            $body['highlight'] = RetrieverBody::highlight();
        }

        return $body;
    }

    /**
     * The hits in rank order, at most `$perDocument` per document, `$topK`
     * in all.
     *
     * @param  list<array<string, mixed>>  $hits
     * @return list<array<string, mixed>>
     */
    private static function candidates(array $hits, int $topK, int $perDocument): array
    {
        $candidates = [];
        $perDocumentCount = [];

        foreach ($hits as $hit) {
            $source = is_array($hit['_source'] ?? null) ? $hit['_source'] : [];
            $document = Citations::string($source, 'document');
            $perDocumentCount[$document] = ($perDocumentCount[$document] ?? 0) + 1;

            if ($perDocumentCount[$document] <= $perDocument) {
                $candidates[] = $hit;
            }

            if (count($candidates) >= $topK) {
                break;
            }
        }

        return $candidates;
    }

    /**
     * The chunks of each candidate's section, or of its neighbours in the
     * same section, read in one `_msearch` (none without expansion).
     *
     * @param  list<array<string, mixed>>  $candidates
     * @return list<list<array<string, mixed>>> Per candidate, the chunks of its section in reading order.
     */
    private function expansions(string $index, ScopedQuery $scope, array $candidates, Expansion $expand): array
    {
        if ($expand === Expansion::None || $candidates === []) {
            return [];
        }

        $bodies = array_map(function (array $hit) use ($scope, $expand): array {
            $source = is_array($hit['_source'] ?? null) ? $hit['_source'] : [];
            $document = Citations::string($source, 'document');
            $version = Citations::string($source, 'version');
            $ordinal = Citations::int($source, 'ordinal');
            $neighbors = $expand === Expansion::Neighbors;
            $section = Citations::string($source, 'section');

            return [
                'query' => ['bool' => ['filter' => match (true) {
                    $neighbors => $scope->chunksOf($document, $version, $ordinal - 1, $ordinal + 1),
                    $section === '' => $scope->chunksOf($document, $version),
                    default => $scope->sectionOf($document, $version, $section),
                }]],
                'sort' => [['ordinal' => 'asc']],
                '_source' => Citations::CHUNK_FIELDS,
                'size' => $neighbors ? 3 : self::SECTION_CHUNKS,
            ];
        }, $candidates);

        $responses = $this->client->msearch($index, $bodies);

        return array_map(function (array $hit, int $position) use ($responses): array {
            $source = is_array($hit['_source'] ?? null) ? $hit['_source'] : [];
            $section = Citations::string($source, 'section');
            $chunks = array_map(
                fn (array $chunk): array => is_array($chunk['_source'] ?? null) ? $chunk['_source'] : [],
                self::hits($responses[$position] ?? []),
            );

            return array_values(array_filter($chunks, fn (array $chunk): bool => Citations::string($chunk, 'section') === $section));
        }, $candidates, array_keys($candidates));
    }

    /**
     * Passages in rank order under the budget. A candidate already inside
     * an earlier passage is skipped, and expansion never repeats a chunk, so
     * text is never duplicated; expansion grows outward from the matched
     * chunk while the budget lasts.
     *
     * @param  list<array<string, mixed>>  $candidates
     * @param  list<list<array<string, mixed>>>  $expansions
     * @return array{0: list<Passage>, 1: bool} The passages, and whether the budget left any out.
     */
    private static function assemble(array $candidates, array $expansions, Budget $budget, bool $highlight): array
    {
        $passages = [];
        $included = [];

        foreach ($candidates as $position => $hit) {
            $source = is_array($hit['_source'] ?? null) ? $hit['_source'] : [];
            $key = Citations::string($source, 'chunk');

            if (isset($included[$key])) {
                continue;
            }

            $tokens = Citations::int($source, 'token_count');

            if (! $budget->fits($tokens)) {
                return [$passages, true];
            }

            $budget->spend($tokens);
            $included[$key] = true;
            $chunks = [$source];
            $ordinal = Citations::int($source, 'ordinal');
            $around = array_values(array_filter($expansions[$position] ?? [], fn (array $chunk): bool => Citations::string($chunk, 'chunk') !== $key));
            $before = array_reverse(array_values(array_filter($around, fn (array $chunk): bool => Citations::int($chunk, 'ordinal') < $ordinal)));
            $after = array_values(array_filter($around, fn (array $chunk): bool => Citations::int($chunk, 'ordinal') > $ordinal));

            foreach ([$after, $before] as $side) {
                foreach ($side as $chunk) {
                    $chunkKey = Citations::string($chunk, 'chunk');
                    $chunkTokens = Citations::int($chunk, 'token_count');

                    if (isset($included[$chunkKey]) || ! $budget->fits($chunkTokens)) {
                        break;
                    }

                    $budget->spend($chunkTokens);
                    $included[$chunkKey] = true;
                    $chunks[] = $chunk;
                }
            }

            usort($chunks, fn (array $first, array $second): int => Citations::int($first, 'ordinal') <=> Citations::int($second, 'ordinal'));
            $score = is_numeric($hit['_score'] ?? null) ? round((float) $hit['_score'], 6) : null;
            $passages[] = Citations::merged($chunks, $source, $score, $highlight ? Citations::highlights($hit) : null);
        }

        return [$passages, false];
    }

    /**
     * Each cited document once, in order of first citation.
     *
     * @param  list<Passage>  $passages
     * @return list<array{document: string, title: string, url: string|null}>
     */
    private static function sources(array $passages): array
    {
        $sources = [];

        foreach ($passages as $passage) {
            $sources[$passage->documentId] ??= ['document' => $passage->document, 'title' => $passage->title, 'url' => $passage->fileUrl];
        }

        return array_values($sources);
    }

    /**
     * One string for a prompt: each passage under its `[n]` marker and
     * citation, then the numbered sources.
     *
     * @param  list<Passage>  $passages
     * @param  list<array{document: string, title: string, url: string|null}>  $sources
     */
    private static function context(array $passages, array $sources): string
    {
        $blocks = [];

        foreach ($passages as $index => $passage) {
            $blocks[] = '['.($index + 1).'] '.$passage->citation()['label']."\n".$passage->text;
        }

        $list = [];

        foreach ($sources as $index => $source) {
            $list[] = ($index + 1).'. '.$source['title'].($source['url'] === null ? '' : ' <'.$source['url'].'>');
        }

        return implode("\n\n", $blocks)."\n\nSources:\n".implode("\n", $list);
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
}
