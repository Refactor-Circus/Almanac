<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use RefactorCircus\Almanac\Domains\Library\Support\Field;

/**
 * The only place that builds request filters (AC 55). Every list it returns
 * starts with the access clause (and the collection, when there is one), so
 * whatever path asks, the cluster pre-filters lexical and semantic
 * candidates, facets and reads alike to what the actor may read.
 */
final readonly class ScopedQuery
{
    public function __construct(
        public AccessFilter $access,
        public ?string $collection,
    ) {}

    /**
     * The collection and the access clause.
     *
     * @return list<array<string, mixed>>
     */
    public function base(): array
    {
        $filters = $this->collection === null ? [] : [['term' => ['collection' => $this->collection]]];
        $filters[] = $this->access->clause();

        return $filters;
    }

    /**
     * Everything a search restricts by: collection, access, every facet
     * filter and the date range.
     *
     * @return list<array<string, mixed>>
     */
    public function search(SearchRequest $request): array
    {
        return [...$this->candidates($request), ...array_values($this->facets($request))];
    }

    /**
     * The facet candidate set (AC 50): collection, access and the date
     * range, without the facet filters, which each facet applies itself.
     *
     * @return list<array<string, mixed>>
     */
    public function candidates(SearchRequest $request): array
    {
        $filters = $this->base();
        $range = array_filter([
            'gte' => $request->updatedFrom?->toIso8601ZuluString(),
            'lte' => $request->updatedTo?->toIso8601ZuluString(),
        ], fn (?string $bound): bool => $bound !== null);

        if ($range !== []) {
            $filters[] = ['range' => ['updated_at' => $range]];
        }

        return $filters;
    }

    /**
     * One clause per filtered field, by key: the field matches any of its
     * values, each word for word (AC 47).
     *
     * @return array<string, array<string, mixed>>
     */
    public function facets(SearchRequest $request): array
    {
        $clauses = [];

        foreach ($request->filters as $key => $filter) {
            $clauses[$key] = self::anyOf($filter['field'], $filter['values']);
        }

        return $clauses;
    }

    /**
     * The facet filters other than the named one (disjunctive faceting).
     *
     * @return list<array<string, mixed>>
     */
    public function facetsExcept(SearchRequest $request, string $key): array
    {
        return array_values(array_diff_key($this->facets($request), [$key => true]));
    }

    /**
     * One chunk by its key.
     *
     * @return list<array<string, mixed>>
     */
    public function chunk(string $key): array
    {
        return [...$this->base(), ['term' => ['chunk' => $key]]];
    }

    /**
     * A document's chunks of one version, optionally an ordinal range of
     * them.
     *
     * @return list<array<string, mixed>>
     */
    public function chunksOf(string $document, string $version, ?int $fromOrdinal = null, ?int $toOrdinal = null): array
    {
        $filters = [...$this->base(), ['term' => ['document' => $document]], ['term' => ['version' => $version]]];
        $range = array_filter(['gte' => $fromOrdinal, 'lte' => $toOrdinal], fn (?int $bound): bool => $bound !== null);

        if ($range !== []) {
            $filters[] = ['range' => ['ordinal' => $range]];
        }

        return $filters;
    }

    /**
     * A document's chunks within one section (the section path joined as
     * the index stores it); callers keep the exact matches.
     *
     * @return list<array<string, mixed>>
     */
    public function sectionOf(string $document, string $version, string $section): array
    {
        return [...$this->chunksOf($document, $version), ['match_phrase' => ['section' => $section]]];
    }

    /**
     * A document, by its slug.
     *
     * @return list<array<string, mixed>>
     */
    public function document(string $slug): array
    {
        return [...$this->base(), ['term' => ['slug' => $slug]]];
    }

    /**
     * The chunks of a document that touch pages `$from` to `$to`.
     *
     * @return list<array<string, mixed>>
     */
    public function pages(string $slug, int $from, int $to): array
    {
        return [...$this->document($slug), ['range' => ['page_start' => ['lte' => $to]]], ['range' => ['page_end' => ['gte' => $from]]]];
    }

    /**
     * A document's chunks within a section.
     *
     * @return list<array<string, mixed>>
     */
    public function section(string $slug, string $section): array
    {
        return [...$this->document($slug), ['match_phrase' => ['section' => $section]]];
    }

    /**
     * Wrap aggregations so they count only what the other facet filters let
     * through.
     *
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    public static function all(array $filters): array
    {
        return $filters === [] ? ['match_all' => (object) []] : ['bool' => ['filter' => $filters]];
    }

    /**
     * @param  list<string>  $values
     * @return array<string, mixed>
     */
    private static function anyOf(Field $field, array $values): array
    {
        return ['bool' => [
            'should' => array_map(fn (string $value): array => ['match' => [$field->field => ['query' => $value, 'operator' => 'and']]], $values),
            'minimum_should_match' => 1,
        ]];
    }
}
