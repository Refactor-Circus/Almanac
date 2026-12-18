<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use RefactorCircus\Almanac\Domains\Library\Enums\FieldMode;
use RefactorCircus\Almanac\Domains\Library\Support\Field;

/**
 * Facet counts (D-018, AC 50), asked in a body of their own with no ranking.
 * Each facet counts documents (a `cardinality` of `document`) and applies
 * every facet filter but its own, so selecting one value does not hide the
 * others. With a query, the candidates are the top `facets.sample_size`
 * hits per shard of the lexical or the semantic query (a `sampler`);
 * without one, the whole filtered collection up to `facets.all_size` values.
 */
final class Facets
{
    private const string SAMPLE = 'sample';

    private const string PREFIX = 'facet_';

    /**
     * The facet body, or null when the collection has no filter fields.
     *
     * @param  array<string, Field>  $fields  The collection's owner types and taxonomies, by key.
     * @return array<string, mixed>|null
     */
    public static function body(SearchRequest $request, ScopedQuery $scope, array $fields): ?array
    {
        $aggregations = [];
        $size = $request->query === null ? SearchSettings::facetAllSize() : SearchSettings::facetSize();

        foreach (self::filterable($fields) as $key => $field) {
            $aggregations[self::PREFIX.$key] = [
                'filter' => ScopedQuery::all($scope->facetsExcept($request, $key)),
                'aggs' => ['values' => [
                    'terms' => ['field' => $field->field.'.keyword', 'size' => $size],
                    'aggs' => ['documents' => ['cardinality' => ['field' => 'document']]],
                ]],
            ];
        }

        if ($aggregations === []) {
            return null;
        }

        $query = ['bool' => ['filter' => $scope->candidates($request)]];

        if ($request->query === null) {
            return ['size' => 0, 'track_total_hits' => false, 'query' => $query, 'aggs' => $aggregations];
        }

        $query['bool']['should'] = [RetrieverBody::lexical($request), RetrieverBody::semantic($request)];
        $query['bool']['minimum_should_match'] = 1;

        return [
            'size' => 0,
            'track_total_hits' => false,
            'query' => $query,
            'aggs' => [self::SAMPLE => ['sampler' => ['shard_size' => SearchSettings::facetSampleSize()], 'aggs' => $aggregations]],
        ];
    }

    /**
     * Facet values by field key, filter fields first, boost fields as `[]`,
     * and the facets that have more values than were returned.
     *
     * @param  array<string, Field>  $fields
     * @param  array<string, mixed>|null  $response
     * @return array{facets: array<string, list<array{value: string, documents: int}>>, truncated: list<string>}
     */
    public static function read(array $fields, ?array $response): array
    {
        $aggregations = is_array($response['aggregations'] ?? null) ? $response['aggregations'] : [];

        if (is_array($aggregations[self::SAMPLE] ?? null)) {
            $aggregations = $aggregations[self::SAMPLE];
        }

        $facets = [];
        $truncated = [];

        foreach ($fields as $key => $field) {
            $facets[$key] = [];
            $values = $aggregations[self::PREFIX.$key]['values'] ?? null;

            if ($field->mode !== FieldMode::Filter || ! is_array($values)) {
                continue;
            }

            foreach (is_array($values['buckets'] ?? null) ? $values['buckets'] : [] as $bucket) {
                $value = is_array($bucket) && is_scalar($bucket['key'] ?? null) ? trim((string) $bucket['key']) : '';

                if ($value === '') {
                    continue;
                }

                $documents = is_array($bucket['documents'] ?? null) && is_numeric($bucket['documents']['value'] ?? null) ? (int) $bucket['documents']['value'] : 0;
                $facets[$key][] = ['value' => $value, 'documents' => $documents];
            }

            if (is_numeric($values['sum_other_doc_count'] ?? null) && (int) $values['sum_other_doc_count'] > 0) {
                $truncated[] = $key;
            }
        }

        return ['facets' => $facets, 'truncated' => $truncated];
    }

    /**
     * @param  array<string, Field>  $fields
     * @return array<string, Field>
     */
    private static function filterable(array $fields): array
    {
        return array_filter($fields, fn (Field $field): bool => $field->mode === FieldMode::Filter);
    }
}
