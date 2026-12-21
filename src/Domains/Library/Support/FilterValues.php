<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Support;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Search\Support\SearchDocumentsResult;

/**
 * The values each filter of a collection holds, with document counts: the
 * no-query listing of SearchDocumentsAction, under the access scope, so a
 * caller never counts a document it cannot read.
 */
final class FilterValues
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'collection' => $schema->string()->required(),
            'facets' => $schema->object()->description('By filter key: each value with how many documents carry it. Boost-only fields are empty.')->required(),
            'truncated_facets' => $schema->array()->items($schema->string())->description('Filters with more values than were listed.')->required(),
        ];
    }

    /**
     * @return array{collection: string, facets: array<string, list<array{value: string, documents: int}>>, truncated_facets: list<string>}
     */
    public static function from(SearchDocumentsResult $result): array
    {
        return [
            'collection' => $result->collection,
            'facets' => $result->facets,
            'truncated_facets' => $result->truncatedFacets,
        ];
    }
}
