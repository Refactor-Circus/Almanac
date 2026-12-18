<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use RefactorCircus\Almanac\Domains\Library\Http\Requests\IndexCollectionRequest;
use RefactorCircus\Almanac\Domains\Library\Http\Requests\ListFilterValuesRequest;
use RefactorCircus\Almanac\Domains\Library\Resources\CollectionResource;

/**
 * The library's collections and the values their filters hold. The first
 * docblock line is the operation's summary in openapi.json.
 */
final class CollectionController
{
    /**
     * List the collections and the filters each takes.
     *
     * @response AnonymousResourceCollection<array<int, CollectionResource>>
     */
    public function index(IndexCollectionRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * List the values each filter of a collection holds, with document counts.
     *
     * @response array{collection: string, facets: array<string, list<array{value: string, documents: int}>>, truncated_facets: list<string>}
     */
    public function filters(ListFilterValuesRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
