<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use Closure;
use RefactorCircus\Almanac\Domains\Index\Exceptions\SearchClusterException;

/**
 * `search.rerank.allow_failures` (AC 48): when a reranked request fails,
 * ask again with the first stage alone and say so. Any other failure, and a
 * failure without reranking, propagates as a SearchClusterException.
 */
final class RerankFallback
{
    /**
     * @template T
     *
     * @param  Closure(SearchRequest): T  $send
     * @return array{0: T, 1: SearchRequest, 2: bool} The response, the request that answered, and whether the reranker failed.
     */
    public static function run(SearchRequest $request, Closure $send): array
    {
        try {
            return [$send($request), $request, false];
        } catch (SearchClusterException $exception) {
            if (! $request->rerank || ! SearchSettings::rerankAllowsFailures()) {
                throw $exception;
            }

            report($exception);
            $firstStage = $request->withoutRerank();

            return [$send($firstStage), $firstStage, true];
        }
    }
}
