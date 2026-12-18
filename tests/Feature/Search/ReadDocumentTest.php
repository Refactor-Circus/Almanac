<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Search\Actions\ReadDocumentAction;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Domains\Search\Data\ReadDocumentData;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentReadActionEvent;
use RefactorCircus\Almanac\Domains\Search\Exceptions\PassageNotFoundException;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Keystone\Testing\FakePermissions;

/**
 * A stored chunk of the `valve` document.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function storedChunk(int $ordinal, array $overrides = []): array
{
    return ['_id' => "uuid-valve:{$ordinal}", '_source' => [
        'chunk' => "uuid-valve:{$ordinal}", 'document' => 'uuid-valve', 'slug' => 'valve', 'collection' => 'manuals', 'title' => 'Valve guide',
        'version' => 'v1', 'file_url' => null, 'passage' => "Valve guide › Setup\n\nChunk {$ordinal}.", 'body_offset' => 21,
        'section' => 'Setup', 'kind' => 'text', 'ordinal' => $ordinal, 'page_start' => $ordinal + 1, 'page_end' => $ordinal + 1,
        'token_count' => 5, 'blocks' => [], ...$overrides,
    ]];
}

/**
 * @param  array<string, mixed>  $input
 * @return array<string, mixed>
 */
function readDocument(array $input, mixed $actor = null): array
{
    return app(ReadDocumentAction::class)->execute(ReadDocumentData::from($input), $actor)->toArray();
}

it('reads a chunk under the access clause, then its neighbours of the same version', function (): void {
    $member = member(permissions: FakePermissions::install());
    $access = app(AccessScope::class)->for($member)->clause();
    $this->search->respondWith(
        FakeSearchClient::response([storedChunk(4)]),
        FakeSearchClient::response([storedChunk(3), storedChunk(4), storedChunk(5), storedChunk(6)]),
    );

    $result = readDocument(['chunk' => 'uuid-valve:4', 'before' => 1, 'after' => 2, 'search_id' => 'search-1'], $member);
    [$lookup, $neighbours] = $this->search->searchBodies();

    expect($lookup)->toMatchArray(['query' => ['bool' => ['filter' => [$access, ['term' => ['chunk' => 'uuid-valve:4']]]]], 'size' => 1])
        ->and($neighbours['query']['bool']['filter'])->toBe([
            $access,
            ['term' => ['document' => 'uuid-valve']],
            ['term' => ['version' => 'v1']],
            ['range' => ['ordinal' => ['gte' => 3, 'lte' => 6]]],
        ])
        ->and($neighbours['sort'])->toBe([['ordinal' => 'asc']])
        ->and($result)->toMatchArray(['search_id' => 'search-1', 'document' => 'valve', 'title' => 'Valve guide', 'collection' => 'manuals', 'file_url' => null])
        ->and(array_column($result['passages'], 'text'))->toBe(['Chunk 3.', 'Chunk 4.', 'Chunk 5.', 'Chunk 6.'])
        ->and($result['passages'][0]['page_url'])->toBeNull()
        ->and($result['passages'][0]['citation'])->toBe(['label' => 'Valve guide, p. 4 § Setup', 'url' => null]);
});

it('does not find a restricted chunk for an actor without its principal', function (): void {
    $permissions = FakePermissions::install();
    $member = member(permissions: $permissions);
    $holder = member('Holder', $permissions);
    $principal = 'user:'.$holder->getMorphClass().':'.$holder->getKey();
    $this->search->respondWith(...array_fill(0, 2, fn (string $index, array $body): array => str_contains((string) json_encode($body), $principal)
        ? FakeSearchClient::response([storedChunk(0, ['visibility' => 'restricted'])])
        : FakeSearchClient::response()));

    expect(readDocument(['chunk' => 'uuid-valve:0'], $holder)['passages'])->toHaveCount(1);

    readDocument(['chunk' => 'uuid-valve:0'], $member);
})->throws(PassageNotFoundException::class, 'does not exist, or you cannot read it');

it('reads a page with at most two pages either side', function (): void {
    $this->search->respondWith(FakeSearchClient::response([storedChunk(2), storedChunk(3)]));

    $result = readDocument(['collection' => 'manuals', 'document' => 'valve', 'page' => 5, 'before' => 3, 'after' => 1], member(permissions: FakePermissions::install()));
    $filter = $this->search->searchBodies()[0]['query']['bool']['filter'];

    expect($filter[0])->toBe(['term' => ['collection' => 'manuals']])
        ->and(array_slice($filter, 2))->toBe([
            ['term' => ['slug' => 'valve']],
            ['range' => ['page_start' => ['lte' => 6]]],
            ['range' => ['page_end' => ['gte' => 3]]],
        ])
        ->and(array_column($result['passages'], 'chunk'))->toBe(['uuid-valve:2', 'uuid-valve:3']);
});

it('reads a section and its subsections only', function (): void {
    $this->search->respondWith(FakeSearchClient::response([
        storedChunk(0, ['section' => 'Setup']),
        storedChunk(1, ['section' => 'Setup › Valve']),
        storedChunk(2, ['section' => 'Setup › Valve › Seals']),
        storedChunk(3, ['section' => 'Maintenance › Setup › Valve']),
    ]));

    $result = readDocument(['collection' => 'manuals', 'document' => 'valve', 'section' => ['Setup', 'Valve']], member(permissions: FakePermissions::install()));

    expect(end($this->search->searchBodies()[0]['query']['bool']['filter']))->toBe(['match_phrase' => ['section' => 'Setup › Valve']])
        ->and(array_column($result['passages'], 'chunk'))->toBe(['uuid-valve:1', 'uuid-valve:2']);
});

it('refuses a read that names neither a chunk, a page nor a section', function (): void {
    readDocument(['collection' => 'manuals', 'document' => 'valve']);
})->throws(ValidationException::class, 'Name a chunk, a page or a section');

it('reports a read with the search id that led to it', function (): void {
    Event::fake([DocumentReadActionEvent::class]);
    $this->search->respondWith(FakeSearchClient::response([storedChunk(1)]));

    readDocument(['chunk' => 'uuid-valve:1', 'search_id' => 'search-9'], member(permissions: FakePermissions::install()));

    Event::assertDispatched(DocumentReadActionEvent::class, fn (DocumentReadActionEvent $event): bool => $event->searchId === 'search-9'
        && $event->document === 'valve'
        && $event->collection === 'manuals'
        && $event->chunks === ['uuid-valve:1']);
});
