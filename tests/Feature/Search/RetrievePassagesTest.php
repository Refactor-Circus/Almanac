<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Search\Actions\RetrievePassagesAction;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Domains\Search\Data\RetrievePassagesData;
use RefactorCircus\Almanac\Domains\Search\Events\PassagesRetrievedActionEvent;
use RefactorCircus\Almanac\Domains\Search\Support\AccessFilter;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Keystone\Testing\FakePermissions;

function retriever(): User
{
    return User::query()->where('email', 'retriever@example.com')->first() ?? member('Retriever', FakePermissions::install());
}

/**
 * @param  array<string, mixed>  $input
 * @return array<string, mixed>
 */
function retrievePassages(array $input, ?AccessFilter $access = null): array
{
    return app(RetrievePassagesAction::class)->execute(RetrievePassagesData::from($input), retriever(), null, $access)->toArray();
}

/**
 * A chunk hit: document `$document`, ordinal `$ordinal`, one page per chunk.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function chunkHit(string $document, int $ordinal, array $overrides = [], float $score = 1.0): array
{
    $context = ucfirst($document).' guide › Setup';
    $body = $overrides['body'] ?? "Step {$ordinal} of the {$document} setup.";
    unset($overrides['body']);

    return [
        '_id' => "{$document}:{$ordinal}",
        '_score' => $score,
        '_source' => [
            'chunk' => "{$document}:{$ordinal}", 'document' => "uuid-{$document}", 'slug' => $document, 'collection' => 'manuals',
            'title' => ucfirst($document).' guide', 'version' => 'v1', 'file_url' => "https://cdn.example.com/{$document}.pdf",
            'passage' => $context."\n\n".$body, 'body_offset' => mb_strlen($context."\n\n"), 'section' => 'Setup', 'kind' => 'text',
            'ordinal' => $ordinal, 'page_start' => $ordinal + 1, 'page_end' => $ordinal + 1, 'token_count' => 100, 'blocks' => [],
            ...$overrides,
        ],
    ];
}

it('retrieves without collapsing, every filter in the retriever, a window of candidates', function (): void {
    $access = app(AccessScope::class)->for(retriever())->clause();

    retrievePassages(['query' => 'install', 'filters' => ['type' => ['Instructions']], 'mode' => 'lexical']);

    $body = $this->search->searchBodies()[0];

    expect($this->search->calls('search'))->toHaveCount(1)
        ->and($body)->not->toHaveKeys(['collapse', 'post_filter', 'aggs'])
        ->and($body['size'])->toBe(50)
        ->and($body['retriever']['standard']['query']['bool']['filter'])->toBe([
            ['term' => ['collection' => 'manuals']],
            $access,
            ['bool' => ['should' => [['match' => ['type' => ['query' => 'Instructions', 'operator' => 'and']]]], 'minimum_should_match' => 1]],
        ]);
});

it('keeps top_k passages, at most max_per_document from one document', function (): void {
    $this->search->respondWith(FakeSearchClient::response([
        chunkHit('alpha', 0), chunkHit('alpha', 1), chunkHit('alpha', 2), chunkHit('beta', 0), chunkHit('gamma', 0),
    ]));

    $result = retrievePassages(['query' => 'setup', 'top_k' => 3, 'max_per_document' => 2]);

    expect(array_column($result['passages'], 'chunk'))->toBe(['alpha:0', 'alpha:1', 'beta:0'])
        ->and(array_column($result['passages'], 'n'))->toBe([1, 2, 3])
        ->and($result['sources'])->toBe([
            ['document' => 'alpha', 'title' => 'Alpha guide', 'url' => 'https://cdn.example.com/alpha.pdf'],
            ['document' => 'beta', 'title' => 'Beta guide', 'url' => 'https://cdn.example.com/beta.pdf'],
        ])
        ->and($result['truncated'])->toBeFalse()
        ->and($result)->not->toHaveKey('context');
});

it('stops adding passages before the token budget is exceeded', function (): void {
    $this->search->respondWith(FakeSearchClient::response([chunkHit('alpha', 0), chunkHit('beta', 0), chunkHit('gamma', 0)]));

    $result = retrievePassages(['query' => 'setup', 'token_budget' => 250]);

    expect(array_column($result['passages'], 'chunk'))->toBe(['alpha:0', 'beta:0'])
        ->and($result['truncated'])->toBeTrue();
});

it('clamps top_k and the budget to their configured maximums', function (): void {
    config()->set('almanac.retrieve.max_k', 2);
    config()->set('almanac.retrieve.max_token_budget', 150);
    $this->search->respondWith(FakeSearchClient::response([chunkHit('alpha', 0), chunkHit('beta', 0), chunkHit('gamma', 0)]));

    $result = retrievePassages(['query' => 'setup', 'top_k' => 30, 'token_budget' => 99999]);

    expect(array_column($result['passages'], 'chunk'))->toBe(['alpha:0'])
        ->and($result['truncated'])->toBeTrue();
});

it('expands to neighbours of the same section, merging overlap and never repeating a chunk', function (): void {
    $this->search->respondWith(
        FakeSearchClient::response([chunkHit('alpha', 1, ['body' => 'Find the valve. Turn it clockwise.']), chunkHit('alpha', 2)]),
        FakeSearchClient::response([
            chunkHit('alpha', 0, ['body' => 'Open the cover. Find the valve.']),
            chunkHit('alpha', 1, ['body' => 'Find the valve. Turn it clockwise.']),
            chunkHit('alpha', 2, ['body' => 'Then close the cover.']),
        ]),
        FakeSearchClient::response([
            chunkHit('alpha', 1), chunkHit('alpha', 2), chunkHit('alpha', 3, ['section' => 'Maintenance']),
        ]),
    );

    $result = retrievePassages(['query' => 'valve', 'expand' => 'neighbors']);
    [$expansion] = $this->search->calls('msearch')[0][1];

    expect($result['passages'])->toHaveCount(1)
        ->and($result['passages'][0])->toMatchArray([
            'chunk' => 'alpha:1',
            'chunks' => ['alpha:0', 'alpha:1', 'alpha:2'],
            'text' => "Open the cover. Find the valve. Turn it clockwise.\n\nThen close the cover.",
            'pages' => ['start' => 1, 'end' => 3],
        ])
        ->and($expansion['query']['bool']['filter'])->toContain(['term' => ['document' => 'uuid-alpha']], ['term' => ['version' => 'v1']], ['range' => ['ordinal' => ['gte' => 0, 'lte' => 2]]])
        ->and($expansion['sort'])->toBe([['ordinal' => 'asc']]);
});

it('expands to the whole section within the budget', function (): void {
    $this->search->respondWith(
        FakeSearchClient::response([chunkHit('alpha', 2)]),
        FakeSearchClient::response([chunkHit('alpha', 0), chunkHit('alpha', 1), chunkHit('alpha', 2), chunkHit('alpha', 3), chunkHit('alpha', 4)]),
    );

    $result = retrievePassages(['query' => 'setup', 'expand' => 'section', 'token_budget' => 300]);
    [$expansion] = $this->search->calls('msearch')[0][1];

    expect($result['passages'][0]['chunks'])->toBe(['alpha:2', 'alpha:3', 'alpha:4'])
        ->and(end($expansion['query']['bool']['filter']))->toBe(['match_phrase' => ['section' => 'Setup']]);
});

it('adds a context string with [n] markers and a numbered source list', function (): void {
    $this->search->respondWith(FakeSearchClient::response([chunkHit('alpha', 0), chunkHit('beta', 4)]));

    $result = retrievePassages(['query' => 'setup', 'format' => 'context']);

    expect($result['context'])->toBe(implode("\n", [
        '[1] Alpha guide, p. 1 § Setup',
        'Step 0 of the alpha setup.',
        '',
        '[2] Beta guide, p. 5 § Setup',
        'Step 4 of the beta setup.',
        '',
        'Sources:',
        '1. Alpha guide <https://cdn.example.com/alpha.pdf>',
        '2. Beta guide <https://cdn.example.com/beta.pdf>',
    ]));
});

it('strips control and zero-width characters from retrieved text', function (): void {
    $this->search->respondWith(FakeSearchClient::response([chunkHit('alpha', 0, ['body' => "Turn\u{200B} the valve\u{0007}.\u{202E}"])]));

    expect(retrievePassages(['query' => 'valve'])['passages'][0]['text'])->toBe('Turn the valve.');
});

it('needs a query', function (): void {
    retrievePassages(['query' => '   ']);
})->throws(ValidationException::class);

it('runs unscoped only when the caller passes an unscoped filter', function (): void {
    retrievePassages(['query' => 'setup', 'mode' => 'semantic'], AccessFilter::everything());

    expect($this->search->searchBodies()[0]['retriever']['standard']['query']['bool']['filter'][1])->toEqual(['match_all' => (object) []]);
});

it('dispatches the retrieved event with the passages and documents it returned', function (): void {
    Event::fake([PassagesRetrievedActionEvent::class]);
    $this->search->respondWith(FakeSearchClient::response([chunkHit('alpha', 0), chunkHit('beta', 0)]));

    $result = retrievePassages(['query' => 'setup']);

    Event::assertDispatched(PassagesRetrievedActionEvent::class, fn (PassagesRetrievedActionEvent $event): bool => $event->searchId === $result['search_id']
        && $event->query === 'setup'
        && $event->resultCount === 2
        && $event->documents === ['alpha', 'beta']
        && $event->chunks === ['alpha:0', 'beta:0']);
});
