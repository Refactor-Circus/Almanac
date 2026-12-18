<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\DestroyDocumentRequest;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\IndexDocumentChunkRequest;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\IndexDocumentRequest;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\IndexDocumentVersionRequest;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\IngestDocumentRequest;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\PurgeDocumentRequest;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\ShowDocumentRequest;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\StoreDocumentRequest;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\UpdateDocumentRequest;
use RefactorCircus\Almanac\Domains\Document\Http\Requests\WithdrawDocumentRequest;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentChunkResource;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentVersionResource;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registered documents. The `@response` types name the payload each
 * request's `persist()` builds; the first docblock line is the operation's
 * summary in openapi.json.
 */
final class DocumentController
{
    /**
     * List documents: every one for managers, else the published ones you may read.
     *
     * @response AnonymousResourceCollection<LengthAwarePaginator<DocumentResource>>
     */
    public function index(IndexDocumentRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Register a document, or update the one with the same external id or slug.
     *
     * @response JsonResponse<ResourceResponse<DocumentResource>, 201>
     */
    public function store(StoreDocumentRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a document.
     *
     * @response DocumentResource
     */
    public function show(ShowDocumentRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Change a document's metadata; only what is sent changes.
     *
     * @response DocumentResource
     */
    public function update(UpdateDocumentRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete a document: it leaves search at once and is erased after the retention period.
     *
     * @response 204
     */
    public function destroy(DestroyDocumentRequest $request): Response
    {
        return $request->persist();
    }

    /**
     * Withdraw a document from search, keeping its record.
     *
     * @response DocumentResource
     */
    public function withdraw(WithdrawDocumentRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Ingest a document now: write its stored chunks, re-chunk them, or start a parse run.
     *
     * @response JsonResponse<array{id: string, document: string, collection: string, outcome: 'written'|'rechunked'|'started'|'removed'|'skipped', written: int, unchanged: int, removed: int}, 202>
     */
    public function ingest(IngestDocumentRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Erase a document now, from every index generation and the database.
     *
     * @response 204
     */
    public function purge(PurgeDocumentRequest $request): Response
    {
        return $request->persist();
    }

    /**
     * List a document's content versions and where each is in ingest.
     *
     * @response AnonymousResourceCollection<array<int, DocumentVersionResource>>
     */
    public function versions(IndexDocumentVersionRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * List the stored chunks of a document's version, in reading order.
     *
     * @response AnonymousResourceCollection<LengthAwarePaginator<DocumentChunkResource>>
     */
    public function chunks(IndexDocumentChunkRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
