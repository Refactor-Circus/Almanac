<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Testing;

use Closure;
use PHPUnit\Framework\Assert;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Exceptions\SearchClusterException;
use RuntimeException;

/**
 * An in-memory SearchClient for tests: it keeps indices, aliases and
 * documents written through bulk, records every request, and answers
 * searches from scripted responses. Swap it in with
 * `Almanac::fakeSearchClient()`.
 */
final class FakeSearchClient implements SearchClient
{
    /**
     * Every call, in order: the method and its arguments.
     *
     * @var list<array{method: string, args: array<int, mixed>}>
     */
    public private(set) array $requests = [];

    /**
     * Index name => document id => source.
     *
     * @var array<string, array<string, array<string, mixed>>>
     */
    public private(set) array $indices = [];

    /**
     * Index name => its create body.
     *
     * @var array<string, array<string, mixed>>
     */
    public private(set) array $bodies = [];

    /**
     * Alias => target indices.
     *
     * @var array<string, list<string>>
     */
    public private(set) array $aliases = [];

    /**
     * Synonym set => rules.
     *
     * @var array<string, list<array{id?: string, synonyms: string}>>
     */
    public private(set) array $synonyms = [];

    /**
     * Inference endpoint id => whether it answers.
     *
     * @var array<string, bool>
     */
    private array $endpoints = [];

    /**
     * Responses served to `search()` and each `msearch()` body, in turn; a
     * closure receives the index and the body.
     *
     * @var list<array<string, mixed>|Closure(string, array<string, mixed>): array<string, mixed>>
     */
    private array $responses = [];

    /** @var array<string, mixed> */
    private array $info = ['version' => ['number' => '9.2.0'], 'cluster_name' => 'fake'];

    private ?string $failing = null;

    /** @var array<string, mixed>|null */
    private ?array $bulkError = null;

    /**
     * Queue responses for the next searches (an msearch takes one per body).
     *
     * @param  array<string, mixed>|Closure(string, array<string, mixed>): array<string, mixed>  ...$responses
     */
    public function respondWith(array|Closure ...$responses): self
    {
        array_push($this->responses, ...array_values($responses));

        return $this;
    }

    /**
     * Declare an inference endpoint, answering or not.
     */
    public function withEndpoint(string $inferenceId, bool $answers = true): self
    {
        $this->endpoints[$inferenceId] = $answers;

        return $this;
    }

    /**
     * Make every call to the named method fail as a cluster outage does.
     */
    public function failOn(string $method): self
    {
        $this->failing = $method;

        return $this;
    }

    /**
     * Make every item of the following bulk requests fail with this error,
     * as a cluster does when inference fails inside a bulk.
     *
     * @param  array<string, mixed>  $error
     */
    public function failBulkItems(array $error): self
    {
        $this->bulkError = $error;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $info
     */
    public function withInfo(array $info): self
    {
        $this->info = $info;

        return $this;
    }

    /**
     * A search response from hits, for scripting.
     *
     * @param  list<array<string, mixed>>  $hits  Each an `_id`, `_score`, `_source` and optional `inner_hits`.
     * @param  array<string, mixed>  $aggregations
     * @return array<string, mixed>
     */
    public static function response(array $hits = [], array $aggregations = []): array
    {
        $response = ['took' => 1, 'hits' => ['total' => ['value' => count($hits), 'relation' => 'eq'], 'hits' => $hits]];

        if ($aggregations !== []) {
            $response['aggregations'] = $aggregations;
        }

        return $response;
    }

    public function search(string $index, array $body): array
    {
        $this->record('search', [$index, $body]);

        return $this->next($index, $body);
    }

    public function msearch(string $index, array $bodies): array
    {
        $this->record('msearch', [$index, $bodies]);

        return array_map(fn (array $body): array => $this->next($index, $body), $bodies);
    }

    public function bulk(array $operations): array
    {
        $this->record('bulk', [$operations]);
        $items = [];

        if ($this->bulkError !== null) {
            foreach ($operations as $operation) {
                $action = (string) array_key_first($operation);

                if (in_array($action, ['index', 'update', 'delete', 'create'], true) && is_array($operation[$action]) && isset($operation[$action]['_id'])) {
                    $items[] = [$action => [...$operation[$action], 'status' => 500, 'error' => $this->bulkError]];
                }
            }

            return ['errors' => true, 'items' => $items];
        }

        for ($i = 0, $count = count($operations); $i < $count; $i++) {
            $action = (string) array_key_first($operations[$i]);
            $meta = $operations[$i][$action];
            $meta = is_array($meta) ? $meta : [];
            $index = $this->resolve((string) ($meta['_index'] ?? ''));
            $id = (string) ($meta['_id'] ?? '');

            if ($action === 'delete') {
                unset($this->indices[$index][$id]);
                $items[] = ['delete' => ['_index' => $index, '_id' => $id, 'status' => 200]];

                continue;
            }

            $source = $operations[++$i] ?? [];

            if ($action === 'update') {
                $doc = is_array($source['doc'] ?? null) ? $source['doc'] : [];
                $this->indices[$index][$id] = [...($this->indices[$index][$id] ?? []), ...$doc];
            } else {
                $this->indices[$index][$id] = $source;
            }

            $items[] = [$action => ['_index' => $index, '_id' => $id, 'status' => 200]];
        }

        return ['errors' => false, 'items' => $items];
    }

    public function ids(string $index, string $field, string $value): array
    {
        $this->record('ids', [$index, $field, $value]);

        return array_map(strval(...), array_keys(array_filter(
            $this->indices[$this->resolve($index)] ?? [],
            fn (array $source): bool => ($source[$field] ?? null) === $value,
        )));
    }

    public function deleteWhere(string $index, string $field, string $value): int
    {
        $this->record('deleteWhere', [$index, $field, $value]);
        $index = $this->resolve($index);
        $before = count($this->indices[$index] ?? []);

        $this->indices[$index] = array_filter($this->indices[$index] ?? [], fn (array $source): bool => ($source[$field] ?? null) !== $value);

        return $before - count($this->indices[$index]);
    }

    public function createIndex(string $name, array $body): void
    {
        $this->record('createIndex', [$name, $body]);
        $this->indices[$name] = [];
        $this->bodies[$name] = $body;
    }

    public function deleteIndex(string $name): void
    {
        $this->record('deleteIndex', [$name]);
        unset($this->indices[$name], $this->bodies[$name]);
    }

    public function indexExists(string $name): bool
    {
        return isset($this->indices[$name]) || ($this->aliases[$name] ?? []) !== [];
    }

    public function isConcreteIndex(string $name): bool
    {
        return isset($this->indices[$name]);
    }

    public function aliasTargets(string $alias): array
    {
        return $this->aliases[$alias] ?? [];
    }

    public function updateAliases(array $actions): void
    {
        $this->record('updateAliases', [$actions]);

        foreach ($actions as $action) {
            foreach ($action as $type => $spec) {
                $alias = (string) ($spec['alias'] ?? '');
                $index = (string) ($spec['index'] ?? '');

                $this->aliases[$alias] = $type === 'add'
                    ? array_values(array_unique([...($this->aliases[$alias] ?? []), $index]))
                    : array_values(array_diff($this->aliases[$alias] ?? [], [$index]));
            }
        }
    }

    public function mapping(string $index): array
    {
        $body = $this->bodies[$this->resolve($index)] ?? [];

        return [$index => ['mappings' => $body['mappings'] ?? []]];
    }

    public function putSynonyms(string $set, array $rules): void
    {
        $this->record('putSynonyms', [$set, $rules]);
        $this->synonyms[$set] = $rules;
    }

    public function inference(string $inferenceId, array $input, ?string $timeout = null): array
    {
        $this->record('inference', [$inferenceId, $input, $timeout]);

        if (($this->endpoints[$inferenceId] ?? true) === false) {
            throw SearchClusterException::during('inference', new RuntimeException("The endpoint [{$inferenceId}] is not ready."));
        }

        return ['sparse_embedding' => [['is_truncated' => false, 'embedding' => ['fake' => 1.0]]]];
    }

    public function inferenceEndpoint(string $inferenceId): ?array
    {
        return array_key_exists($inferenceId, $this->endpoints) ? ['endpoints' => [['inference_id' => $inferenceId]]] : null;
    }

    public function info(): array
    {
        return $this->info;
    }

    /**
     * The documents stored in an index (or behind an alias).
     *
     * @return array<string, array<string, mixed>>
     */
    public function documents(string $index): array
    {
        return $this->indices[$this->resolve($index)] ?? [];
    }

    /**
     * The recorded calls of one method.
     *
     * @return list<array<int, mixed>>
     */
    public function calls(string $method): array
    {
        return array_values(array_map(
            fn (array $request): array => $request['args'],
            array_filter($this->requests, fn (array $request): bool => $request['method'] === $method),
        ));
    }

    /**
     * Every request body searched, msearch bodies flattened.
     *
     * @return list<array<string, mixed>>
     */
    public function searchBodies(): array
    {
        $bodies = [];

        foreach ($this->requests as $request) {
            if ($request['method'] === 'search') {
                $bodies[] = $request['args'][1];
            }

            if ($request['method'] === 'msearch') {
                array_push($bodies, ...$request['args'][1]);
            }
        }

        return $bodies;
    }

    public function assertNothingSearched(): void
    {
        Assert::assertSame([], $this->searchBodies(), 'Something was searched.');
    }

    /**
     * @param  array<int, mixed>  $args
     */
    private function record(string $method, array $args): void
    {
        if ($this->failing === $method) {
            throw SearchClusterException::during($method, new RuntimeException('The fake cluster is down.'));
        }

        $this->requests[] = ['method' => $method, 'args' => $args];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function next(string $index, array $body): array
    {
        $response = array_shift($this->responses) ?? self::response();

        return $response instanceof Closure ? $response($index, $body) : $response;
    }

    private function resolve(string $name): string
    {
        $targets = $this->aliases[$name] ?? [];

        return $targets === [] ? $name : $targets[0];
    }
}
