<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Contracts;

/**
 * Almanac's only way to Elasticsearch (AC 2). Bodies are plain arrays, so
 * the request a test records is the request the cluster would get. Reads go
 * to `index.connection`, writes, aliases and inference to
 * `index.write_connection`. Every failure is a SearchClusterException.
 */
interface SearchClient
{
    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function search(string $index, array $body): array;

    /**
     * One `_msearch` against one index: a response per body, in order.
     *
     * @param  list<array<string, mixed>>  $bodies
     * @return list<array<string, mixed>>
     */
    public function msearch(string $index, array $bodies): array;

    /**
     * `_bulk` operations (action line, then source line for index/update).
     *
     * @param  list<array<string, mixed>>  $operations
     * @return array<string, mixed>
     */
    public function bulk(array $operations): array;

    /**
     * The `_id`s of every index document whose `field` equals `value`.
     *
     * @return list<string>
     */
    public function ids(string $index, string $field, string $value): array;

    /**
     * Delete every index document whose `field` equals `value`; the count.
     */
    public function deleteWhere(string $index, string $field, string $value): int;

    /**
     * @param  array<string, mixed>  $body  `settings` and `mappings`.
     */
    public function createIndex(string $name, array $body): void;

    public function deleteIndex(string $name): void;

    public function indexExists(string $name): bool;

    /**
     * Whether the name is a concrete index rather than an alias.
     */
    public function isConcreteIndex(string $name): bool;

    /**
     * The indices an alias points at; [] when it points nowhere.
     *
     * @return list<string>
     */
    public function aliasTargets(string $alias): array;

    /**
     * One atomic `_aliases` call.
     *
     * @param  list<array<string, mixed>>  $actions
     */
    public function updateAliases(array $actions): void;

    /**
     * @return array<string, mixed>
     */
    public function mapping(string $index): array;

    /**
     * Replace a synonym set.
     *
     * @param  list<array{id?: string, synonyms: string}>  $rules
     */
    public function putSynonyms(string $set, array $rules): void;

    /**
     * Run an inference endpoint once.
     *
     * @param  list<string>  $input
     * @return array<string, mixed>
     */
    public function inference(string $inferenceId, array $input, ?string $timeout = null): array;

    /**
     * The endpoint's definition, or null when it does not exist.
     *
     * @return array<string, mixed>|null
     */
    public function inferenceEndpoint(string $inferenceId): ?array;

    /**
     * The cluster's `GET /` answer (version and name).
     *
     * @return array<string, mixed>
     */
    public function info(): array;
}
