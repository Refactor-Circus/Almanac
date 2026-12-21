<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\ResourceResponse;
use RefactorCircus\Almanac\Domains\Eval\Http\Requests\ImportEvalSetRequest;
use RefactorCircus\Almanac\Domains\Eval\Http\Requests\IndexEvalRunRequest;
use RefactorCircus\Almanac\Domains\Eval\Http\Requests\IndexEvalSetRequest;
use RefactorCircus\Almanac\Domains\Eval\Http\Requests\RecordJudgmentsRequest;
use RefactorCircus\Almanac\Domains\Eval\Http\Requests\RunEvalRequest;
use RefactorCircus\Almanac\Domains\Eval\Resources\EvalRunResource;
use RefactorCircus\Almanac\Domains\Eval\Resources\EvalSetResource;

/**
 * Eval sets, runs and judgments. The first docblock line is the
 * operation's summary in openapi.json.
 */
final class EvalController
{
    /**
     * List eval sets.
     *
     * @response AnonymousResourceCollection<array<int, EvalSetResource>>
     */
    public function index(IndexEvalSetRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Import an eval set (JSONL, or TREC topics and qrels); re-importing replaces its queries and keeps human judgments.
     *
     * @response JsonResponse<ResourceResponse<EvalSetResource>, 201>
     */
    public function store(ImportEvalSetRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Run an eval set against the alias or an index, and store the scored run.
     *
     * @response JsonResponse<ResourceResponse<EvalRunResource>, 201>
     */
    public function run(RunEvalRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * List a set's runs with their metrics, newest first.
     *
     * @response AnonymousResourceCollection<array<int, EvalRunResource>>
     */
    public function runs(IndexEvalRunRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Record human relevance grades (0 to 3) on a set.
     *
     * @response array{set: string, recorded: int}
     */
    public function judge(RecordJudgmentsRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
