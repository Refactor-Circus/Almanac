<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use RefactorCircus\Almanac\Domains\Index\Http\Requests\CompareGenerationsRequest;
use RefactorCircus\Almanac\Domains\Index\Http\Requests\IndexGenerationRequest;
use RefactorCircus\Almanac\Domains\Index\Http\Requests\PointGenerationRequest;
use RefactorCircus\Almanac\Domains\Index\Http\Requests\RetireGenerationRequest;
use RefactorCircus\Almanac\Domains\Index\Http\Requests\StoreGenerationRequest;
use RefactorCircus\Almanac\Domains\Index\Resources\IndexGenerationResource;

/**
 * Index generations and the alias swap. The first docblock line is the
 * operation's summary in openapi.json.
 */
final class GenerationController
{
    /**
     * List index generations, newest first.
     *
     * @response AnonymousResourceCollection<array<int, IndexGenerationResource>>
     */
    public function index(IndexGenerationRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Create a generation: a new concrete index with the current mapping, optionally pointed at once.
     *
     * @response JsonResponse<ResourceResponse<IndexGenerationResource>, 201>
     */
    public function store(StoreGenerationRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Point the alias at a generation, behind the eval gate unless forced.
     *
     * @response IndexGenerationResource
     */
    public function point(PointGenerationRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Retire a generation that is not live, optionally deleting its index.
     *
     * @response IndexGenerationResource
     */
    public function retire(RetireGenerationRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Compare two indexes or aliases on a sample of documents.
     *
     * @response array{summary: array<string, int>, documents: list<array{key: string, slug: string, status: string, from: int, to: int}>, truncated: bool}
     */
    public function compare(CompareGenerationsRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
