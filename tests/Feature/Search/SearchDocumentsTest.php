<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Index\Exceptions\SearchClusterException;
use RefactorCircus\Almanac\Domains\Index\Support\IndexMapping;
use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentsSearchedActionEvent;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentsSearchingActionEvent;
use RefactorCircus\Almanac\Domains\Search\Support\SearchDocumentsResult;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Testing\FakePermissions;

/**
 * Run a document search as a member and return the result as an array.
 *
 * @param  array<string, mixed>  $input
 * @return array<string, mixed>
 */
function searchDocuments(array $input, mixed $actor = null): array
{
    $actor ??= searcher();
    $result = app(SearchDocumentsAction::class)->execute(SearchDocumentsData::from($input), $actor);

    expect($result)->toBeInstanceOf(SearchDocumentsResult::class);

    return $result->toArray();
}

/**
 * The member every search of a test runs as, made once per test.
 */
function searcher(): User
{
    return User::query()->where('email', 'searcher@example.com')->first() ?? member('Searcher', FakePermissions::install());
}

/**
 * The lexical bool a plain query sends.
 *
 * @param  list<array<string, mixed>>  $should
 * @return array<string, mixed>
 */
function lexicalQuery(string $query, array $should = []): array
{
    $bool = ['must' => [['multi_match' => ['query' => $query, 'fields' => ['title^2', 'section^1.5', 'passage', 'passage.exact^2']]]]];

    return ['bool' => $should === [] ? $bool : [...$bool, 'should' => $should]];
}

/**
 * @param  list<array<string, mixed>>  $should
 * @return array<string, mixed>
 */
function semanticQuery(string $query, array $should = []): array
{
    $bool = ['must' => [['semantic' => ['field' => 'passage_semantic', 'query' => $query]]]];

    return ['bool' => $should === [] ? $bool : [...$bool, 'should' => $should]];
}

/**
 * A collapsed document hit with one best chunk.
 *
 * @param  array<string, mixed>  $chunk
 * @return array<string, mixed>
 */
function documentHit(string $slug = 'door-closer', array $chunk = [], float $score = 0.9): array
{
    $context = 'Door closer guide › Installation › Adjusting the backcheck';

    return [
        '_id' => $slug.':1',
        '_score' => $score,
        '_source' => [
            'document' => 'uuid-'.$slug, 'slug' => $slug, 'title' => 'Door closer guide', 'collection' => 'manuals',
            'file_url' => 'https://cdn.example.com/door.pdf', 'version' => 'sha256:1', 'updated_at' => '2026-02-03T00:00:00Z',
            'manufacturer' => ['Acme'], 'product_line' => ['4040XP'], 'type' => ['Instructions'], 'topic' => [],
        ],
        'inner_hits' => ['best_chunks' => ['hits' => ['hits' => [[
            '_score' => $score,
            '_source' => [
                'chunk' => 'uuid-'.$slug.':aaa', 'passage' => $context."\n\nTurn the BC valve clockwise.", 'body_offset' => mb_strlen($context."\n\n"),
                'section' => 'Installation › Adjusting the backcheck', 'kind' => 'text', 'ordinal' => 4, 'page_start' => 14, 'page_end' => 15,
                'token_count' => 10, 'blocks' => [['ref' => 'p14-b6', 'page' => 14, 'box' => ['left' => 0.08, 'top' => 0.61, 'width' => 0.84, 'height' => 0.12]]],
                ...$chunk,
            ],
        ]]]]],
    ];
}

it('sends a hybrid rrf retriever with every filter, access included, inside the retriever filter', function (): void {
    $member = member(permissions: FakePermissions::install());
    $access = app(AccessScope::class)->for($member)->clause();

    searchDocuments([
        'query' => 'adjust backcheck',
        'filters' => ['manufacturer' => ['Acme']],
        'boosts' => ['product_line' => ['4040XP']],
        'updated_from' => '2026-01-01',
    ], $member);

    $boosts = [
        ['match' => ['product_line' => ['query' => '4040XP', 'operator' => 'and', 'boost' => 1.0]]],
        ['match' => ['passage' => ['query' => '4040XP', 'operator' => 'and', 'boost' => 1.0]]],
    ];
    $manufacturer = ['bool' => ['should' => [['match' => ['manufacturer' => ['query' => 'Acme', 'operator' => 'and']]]], 'minimum_should_match' => 1]];
    [$body] = $this->search->searchBodies();

    expect($this->search->calls('msearch'))->toHaveCount(1)
        ->and($this->search->calls('msearch')[0][0])->toBe('almanac')
        ->and($body)->not->toHaveKey('post_filter')
        ->and($body['retriever'])->toBe(['rrf' => [
            'retrievers' => [
                ['standard' => ['query' => lexicalQuery('adjust backcheck', $boosts)]],
                ['standard' => ['query' => semanticQuery('adjust backcheck', $boosts)]],
            ],
            'rank_window_size' => 50,
            'rank_constant' => 60,
            'filter' => [
                ['term' => ['collection' => 'manuals']],
                $access,
                ['range' => ['updated_at' => ['gte' => '2026-01-01T00:00:00Z']]],
                $manufacturer,
            ],
        ]])
        ->and($body['collapse'])->toBe(['field' => 'document', 'inner_hits' => [
            'name' => 'best_chunks',
            'size' => 3,
            'sort' => [['_score' => 'desc']],
            '_source' => ['chunk', 'passage', 'body_offset', 'section', 'kind', 'ordinal', 'page_start', 'page_end', 'token_count', 'blocks'],
        ]])
        ->and($body['_source'])->toBe(['document', 'slug', 'title', 'collection', 'file_url', 'version', 'updated_at', 'manufacturer', 'product_line', 'type', 'topic'])
        ->and([$body['from'], $body['size']])->toBe([0, 10]);
});

it('sends a lexical or semantic standard retriever with the filters in bool.filter', function (string $mode, string $query): void {
    $member = member(permissions: FakePermissions::install());
    $access = app(AccessScope::class)->for($member)->clause();

    searchDocuments(['query' => 'backcheck', 'mode' => $mode], $member);

    $expected = $query === 'lexical' ? lexicalQuery('backcheck') : semanticQuery('backcheck');
    $expected['bool']['filter'] = [['term' => ['collection' => 'manuals']], $access];

    expect($this->search->searchBodies()[0]['retriever'])->toBe(['standard' => ['query' => $expected]]);
})->with([
    'lexical' => ['lexical', 'lexical'],
    'semantic' => ['semantic', 'semantic'],
]);

it('sends weighted rrf and linear retrievers from config', function (): void {
    config()->set('almanac.search.rrf.weights', ['lexical' => 2.0, 'semantic' => 1.0]);
    searchDocuments(['query' => 'backcheck']);

    config()->set('almanac.search.linear.weights', ['lexical' => 0.3, 'semantic' => 0.7]);
    searchDocuments(['query' => 'backcheck', 'mode' => 'linear']);

    [$rrf, , $linear] = $this->search->searchBodies();

    expect($rrf['retriever']['rrf']['retrievers'])->toBe([
        ['retriever' => ['standard' => ['query' => lexicalQuery('backcheck')]], 'weight' => 2.0],
        ['retriever' => ['standard' => ['query' => semanticQuery('backcheck')]], 'weight' => 1.0],
    ])
        ->and($linear['retriever'])->toBe(['linear' => [
            'retrievers' => [
                ['retriever' => ['standard' => ['query' => lexicalQuery('backcheck')]], 'weight' => 0.3, 'normalizer' => 'minmax'],
                ['retriever' => ['standard' => ['query' => semanticQuery('backcheck')]], 'weight' => 0.7, 'normalizer' => 'minmax'],
            ],
            'rank_window_size' => 50,
            'filter' => $linear['retriever']['linear']['filter'],
        ]])
        ->and($linear['retriever']['linear']['filter'][0])->toBe(['term' => ['collection' => 'manuals']]);
});

it('refuses a linear normalizer Elasticsearch does not know', function (): void {
    config()->set('almanac.search.linear.normalizer', 'zscore');

    expect(fn (): array => searchDocuments(['query' => 'backcheck', 'mode' => 'linear']))
        ->toThrow(ConfigurationException::class, 'almanac.search.linear.normalizer');
});

it('sends no boost clause when the boost weight is 0', function (): void {
    config()->set('almanac.search.boost_weight', 0);

    searchDocuments(['query' => 'backcheck', 'boosts' => ['product_line' => ['4040XP']], 'mode' => 'lexical']);

    expect($this->search->searchBodies()[0]['retriever']['standard']['query']['bool'])->not->toHaveKey('should');
});

it('reranks only when config turns it on, and a request can turn it off', function (): void {
    searchDocuments(['query' => 'backcheck', 'rerank' => true]);
    expect($this->search->searchBodies()[0]['retriever'])->toHaveKey('rrf');

    config()->set('almanac.search.rerank.enabled', true);
    config()->set('almanac.search.rerank.inference_id', 'my-reranker');
    $result = searchDocuments(['query' => 'backcheck']);
    $reranker = $this->search->searchBodies()[2]['retriever']['text_similarity_reranker'];

    expect($result['reranked'])->toBeTrue()
        ->and($reranker)->toMatchArray(['field' => 'passage', 'inference_id' => 'my-reranker', 'inference_text' => 'backcheck', 'rank_window_size' => 50])
        ->and($reranker['retriever'])->toHaveKey('rrf');

    $result = searchDocuments(['query' => 'backcheck', 'rerank' => false]);
    expect($result['reranked'])->toBeFalse()
        ->and($this->search->searchBodies()[4]['retriever'])->toHaveKey('rrf');
});

it('falls back to first-stage order when the reranker fails, and says so', function (): void {
    config()->set('almanac.search.rerank.enabled', true);
    config()->set('almanac.search.rerank.inference_id', 'my-reranker');
    $this->search->respondWith(fn (): array => throw SearchClusterException::during('msearch', new RuntimeException('reranker down')));

    $result = searchDocuments(['query' => 'backcheck']);

    expect($result['reranked'])->toBeFalse()
        ->and($result['rerank_failed'])->toBeTrue()
        ->and($this->search->searchBodies()[2]['retriever'])->toHaveKey('rrf');
});

it('propagates a cluster failure', function (): void {
    $this->search->failOn('msearch');

    searchDocuments(['query' => 'backcheck']);
})->throws(SearchClusterException::class);

it('maps collapsed hits to documents with their best passages, citations and body-only highlights', function (): void {
    $this->search->respondWith(FakeSearchClient::response([documentHit()]), FakeSearchClient::response());
    $highlightedHit = documentHit();
    $highlightedHit['inner_hits']['best_chunks']['hits']['hits'][0]['highlight'] = ['passage' => ['Turn the <em>BC</em> valve clockwise.', 'Door closer <em>guide</em>']];
    $this->search->respondWith(FakeSearchClient::response([$highlightedHit]));

    $result = searchDocuments(['query' => 'backcheck']);
    $highlighted = searchDocuments(['query' => 'BC valve', 'highlight' => true]);

    expect($result['results'][0])->toMatchArray([
        'document' => 'door-closer',
        'title' => 'Door closer guide',
        'collection' => 'manuals',
        'file_url' => 'https://cdn.example.com/door.pdf',
        'score' => 0.9,
        'owners' => ['manufacturer' => ['Acme'], 'product_line' => ['4040XP']],
        'terms' => ['type' => ['Instructions'], 'topic' => []],
        'updated_at' => '2026-02-03T00:00:00Z',
    ])
        ->and($result['results'][0]['passages'][0])->toBe([
            'chunk' => 'uuid-door-closer:aaa',
            'document' => 'door-closer',
            'title' => 'Door closer guide',
            'version' => 'sha256:1',
            'text' => 'Turn the BC valve clockwise.',
            'truncated' => false,
            'section' => ['Installation', 'Adjusting the backcheck'],
            'kind' => 'text',
            'pages' => ['start' => 14, 'end' => 15],
            'page_url' => 'https://cdn.example.com/door.pdf#page=14',
            'citation' => ['label' => 'Door closer guide, pp. 14–15 § Adjusting the backcheck', 'url' => 'https://cdn.example.com/door.pdf#page=14'],
            'blocks' => [['ref' => 'p14-b6', 'page' => 14, 'box' => ['left' => 0.08, 'top' => 0.61, 'width' => 0.84, 'height' => 0.12]]],
        ])
        ->and($highlighted['results'][0]['passages'][0]['highlights'])->toBe(['Turn the <em>BC</em> valve clockwise.'])
        ->and($this->search->searchBodies()[2]['collapse']['inner_hits']['highlight'])->toBe(['fields' => ['passage' => ['type' => 'unified', 'number_of_fragments' => 2, 'fragment_size' => 150]]]);
});

it('truncates long passages at a word boundary and leaves boxes out when asked', function (): void {
    config()->set('almanac.search.max_passage_chars', 20);
    $this->search->respondWith(FakeSearchClient::response([documentHit()]));

    $passage = searchDocuments(['query' => 'backcheck', 'include_boxes' => false])['results'][0]['passages'][0];

    expect($passage['text'])->toBe('Turn the BC valve')
        ->and($passage['truncated'])->toBeTrue()
        ->and($passage)->not->toHaveKey('blocks');
});

it('counts facets disjunctively over the sampled candidates, drops blanks and reports truncation', function (): void {
    $this->search->respondWith(FakeSearchClient::response(), FakeSearchClient::response([], ['sample' => [
        'facet_manufacturer' => ['values' => ['sum_other_doc_count' => 0, 'buckets' => [
            ['key' => 'Acme', 'doc_count' => 4, 'documents' => ['value' => 2]],
            ['key' => '', 'doc_count' => 1, 'documents' => ['value' => 1]],
        ]]],
        'facet_type' => ['values' => ['sum_other_doc_count' => 3, 'buckets' => [['key' => 'Instructions', 'doc_count' => 2, 'documents' => ['value' => 1]]]]],
        'facet_topic' => ['values' => ['sum_other_doc_count' => 0, 'buckets' => []]],
    ]]));

    $result = searchDocuments(['query' => 'backcheck', 'filters' => ['manufacturer' => ['Acme'], 'type' => ['Instructions']]]);
    [, $facets] = $this->search->searchBodies();
    $manufacturer = ['bool' => ['should' => [['match' => ['manufacturer' => ['query' => 'Acme', 'operator' => 'and']]]], 'minimum_should_match' => 1]];
    $type = ['bool' => ['should' => [['match' => ['type' => ['query' => 'Instructions', 'operator' => 'and']]]], 'minimum_should_match' => 1]];
    $aggregations = $facets['aggs']['sample']['aggs'];

    expect($result['facets'])->toBe([
        'manufacturer' => [['value' => 'Acme', 'documents' => 2]],
        'product_line' => [],
        'type' => [['value' => 'Instructions', 'documents' => 1]],
        'topic' => [],
    ])
        ->and($result['truncated_facets'])->toBe(['type'])
        ->and($facets['size'])->toBe(0)
        ->and($facets['query']['bool']['filter'])->toHaveCount(2)
        ->and($facets['query']['bool']['should'])->toBe([lexicalQuery('backcheck'), semanticQuery('backcheck')])
        ->and($facets['aggs']['sample']['sampler'])->toBe(['shard_size' => 100])
        ->and(array_keys($aggregations))->toBe(['facet_manufacturer', 'facet_type', 'facet_topic'])
        ->and($aggregations['facet_manufacturer']['filter'])->toBe(['bool' => ['filter' => [$type]]])
        ->and($aggregations['facet_type']['filter'])->toBe(['bool' => ['filter' => [$manufacturer]]])
        ->and($aggregations['facet_topic']['filter'])->toBe(['bool' => ['filter' => [$manufacturer, $type]]])
        ->and($aggregations['facet_manufacturer']['aggs']['values'])->toBe([
            'terms' => ['field' => 'manufacturer.keyword', 'size' => 20],
            'aggs' => ['documents' => ['cardinality' => ['field' => 'document']]],
        ]);
});

it('lists unsampled facets without a query, making no semantic call and returning no results', function (): void {
    $this->search->respondWith(FakeSearchClient::response([], ['facet_manufacturer' => ['values' => ['sum_other_doc_count' => 5, 'buckets' => []]]]));

    $result = searchDocuments(['filters' => ['type' => ['Instructions']]]);
    $body = $this->search->searchBodies()[0];

    expect($this->search->calls('msearch'))->toBe([])
        ->and($this->search->searchBodies())->toHaveCount(1)
        ->and($body)->not->toHaveKeys(['retriever', 'query.bool.should'])
        ->and($body['size'])->toBe(0)
        ->and(json_encode($body))->not->toContain('semantic')
        ->and($body['aggs']['facet_manufacturer']['aggs']['values']['terms']['size'])->toBe(1000)
        ->and($result['results'])->toBe([])
        ->and($result['truncated_facets'])->toBe(['manufacturer'])
        ->and($result['mode'])->toBeNull();
});

it('clamps the size and refuses a page beyond the rank window', function (): void {
    searchDocuments(['query' => 'backcheck', 'size' => 500, 'page' => 2]);

    expect($this->search->searchBodies()[0])->toMatchArray(['from' => 20, 'size' => 20]);

    searchDocuments(['query' => 'backcheck', 'size' => 20, 'page' => 3]);
})->throws(ValidationException::class, 'Results stop at 50');

it('refuses an unknown collection, filter or boost under its key', function (array $input, string $key): void {
    try {
        searchDocuments(['query' => 'backcheck', ...$input]);
        $this->fail('The search was not refused.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($key);
    }

    $this->search->assertNothingSearched();
})->with([
    'collection' => [['collection' => 'recipes'], 'collection'],
    'filter' => [['filters' => ['colour' => ['red']]], 'filters.colour'],
    'boost-mode key as a filter' => [['filters' => ['product_line' => ['4040XP']]], 'filters.product_line'],
    'filter-mode key as a boost' => [['boosts' => ['manufacturer' => ['Acme']]], 'boosts.manufacturer'],
    'taxonomy the collection lacks' => [['collection' => 'policies', 'filters' => ['type' => ['x']]], 'filters.type'],
]);

it('dispatches read events with the search id, and the query only while config allows', function (): void {
    Event::fake([DocumentsSearchingActionEvent::class, DocumentsSearchedActionEvent::class]);
    $this->search->respondWith(FakeSearchClient::response([documentHit()]));

    $result = searchDocuments(['query' => 'backcheck', 'filters' => ['manufacturer' => ['Acme']]]);

    Event::assertDispatched(DocumentsSearchingActionEvent::class, fn (DocumentsSearchingActionEvent $event): bool => $event instanceof ReadActionEvent && $event->query === 'backcheck');
    Event::assertDispatched(DocumentsSearchedActionEvent::class, fn (DocumentsSearchedActionEvent $event): bool => $event instanceof ReadActionEvent
        && $event->searchId === $result['search_id']
        && $event->query === 'backcheck'
        && $event->collection === 'manuals'
        && $event->mode === 'hybrid'
        && $event->filters === ['manufacturer' => ['Acme']]
        && $event->resultCount === 1
        && $event->documents === ['door-closer']
        && $event->chunks === ['uuid-door-closer:aaa']
        && $event->actor !== null);

    config()->set('almanac.search.events.include_query', false);
    searchDocuments(['query' => 'secret question']);

    Event::assertDispatched(DocumentsSearchedActionEvent::class, fn (DocumentsSearchedActionEvent $event): bool => $event->query === null);
    Event::assertNotDispatched(DocumentsSearchingActionEvent::class, fn (DocumentsSearchingActionEvent $event): bool => $event->query === 'secret question');
});

it('matches nothing for a guest while guests are off', function (): void {
    $result = app(SearchDocumentsAction::class)->execute(new SearchDocumentsData(query: 'backcheck', updatedTo: Carbon::parse('2026-06-01')))->toArray();

    expect($this->search->searchBodies()[0]['retriever']['rrf']['filter'][1])->toEqual(['bool' => ['must_not' => [['match_all' => (object) []]]]])
        ->and($this->search->searchBodies()[0]['retriever']['rrf']['filter'][2])->toBe(['range' => ['updated_at' => ['lte' => '2026-06-01T00:00:00Z']]])
        ->and($result['results'])->toBe([]);
});

it('applies a collection synonym analyzer to the lexical retriever only', function (): void {
    config()->set('almanac.collections.manuals.synonyms', 'hardware');

    searchDocuments(['query' => 'backcheck']);

    [$lexical, $semantic] = $this->search->searchBodies()[0]['retriever']['rrf']['retrievers'];

    expect($lexical['standard']['query']['bool']['must'][0]['multi_match']['analyzer'])->toBe(IndexMapping::synonymAnalyzer('hardware'))
        ->and($semantic['standard']['query'])->toBe(semanticQuery('backcheck'));
});
