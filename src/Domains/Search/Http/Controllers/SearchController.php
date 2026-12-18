<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Search\Http\Requests\ReadChunkRequest;
use RefactorCircus\Almanac\Domains\Search\Http\Requests\ReadPageRequest;
use RefactorCircus\Almanac\Domains\Search\Http\Requests\RetrievePassagesRequest;
use RefactorCircus\Almanac\Domains\Search\Http\Requests\SearchDocumentsRequest;

/**
 * Search, retrieval and reading. Each request's `persist()` calls the action
 * its MCP tool calls; the first docblock line is the operation's summary in
 * openapi.json.
 */
final class SearchController
{
    /**
     * Search documents: ranked documents with their best passages and facet counts.
     *
     * @response array{search_id: string, collection: string, results: list<array<string, mixed>>, facets: array<string, list<array{value: string, documents: int}>>, truncated_facets: list<string>, mode: string|null, reranked: bool, page: int, size: int, rerank_failed?: bool, interpreted?: array<string, mixed>}
     */
    public function search(SearchDocumentsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Retrieve passages to answer a question, with citations, under a token budget.
     *
     * @response array{search_id: string, collection: string, passages: list<array<string, mixed>>, sources: list<array{document: string, title: string, url: string|null}>, truncated: bool, mode: string, reranked: bool, context?: string, rerank_failed?: bool, interpreted?: array<string, mixed>}
     */
    public function retrieve(RetrievePassagesRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Read a passage by its chunk key, with up to 3 neighbours either side.
     *
     * @response array{search_id: string|null, document: string, title: string, collection: string, file_url: string|null, passages: list<array<string, mixed>>}
     */
    public function chunk(ReadChunkRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Read a page of a document, with up to 2 pages either side.
     *
     * @response array{search_id: string|null, document: string, title: string, collection: string, file_url: string|null, passages: list<array<string, mixed>>}
     */
    public function page(ReadPageRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
