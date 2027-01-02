<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;
use RefactorCircus\Keystone\Packages\PackageRegistry;

/**
 * The `almanac.search` and `almanac.retrieve` config, read on every call
 * with its documented defaults, so a host or a test that changes config at
 * runtime is seen at once.
 */
final class SearchSettings
{
    public static function mode(): RetrievalMode
    {
        $mode = config('almanac.search.mode', 'hybrid');
        $resolved = $mode instanceof RetrievalMode ? $mode : RetrievalMode::tryFrom(is_string($mode) ? $mode : '');

        if ($resolved === null) {
            throw ConfigurationException::forEntry('almanac.search.mode', 'be lexical, semantic, hybrid or linear');
        }

        return $resolved;
    }

    /**
     * Candidates each first-stage retriever contributes (B-03).
     */
    public static function rankWindow(): int
    {
        return self::int('almanac.search.rank_window', 50, 1);
    }

    public static function rankConstant(): int
    {
        return self::int('almanac.search.rrf.rank_constant', 60, 1);
    }

    /**
     * Per-retriever RRF weights (Elasticsearch 9.2+), or null for plain RRF.
     *
     * @return array{lexical: float, semantic: float}|null
     */
    public static function rrfWeights(): ?array
    {
        $weights = config('almanac.search.rrf.weights');

        return is_array($weights) ? self::weights($weights) : null;
    }

    /**
     * @return array{lexical: float, semantic: float}
     */
    public static function linearWeights(): array
    {
        $weights = config('almanac.search.linear.weights');

        return self::weights(is_array($weights) ? $weights : []);
    }

    public static function linearNormalizer(): string
    {
        $normalizer = config('almanac.search.linear.normalizer');

        return is_string($normalizer) && $normalizer !== '' ? $normalizer : 'minmax';
    }

    /**
     * The `rerank` feature, for the signed-in user.
     */
    public static function rerankEnabled(): bool
    {
        return app(PackageRegistry::class)->get('almanac')->active('rerank');
    }

    /**
     * The reranker's inference endpoint, required while reranking is on.
     */
    public static function rerankInferenceId(): string
    {
        $id = config('almanac.search.rerank.inference_id');

        if (! is_string($id) || $id === '') {
            throw ConfigurationException::forEntry('almanac.search.rerank.inference_id', 'name an inference endpoint while search.rerank.enabled is on');
        }

        return $id;
    }

    public static function rerankWindow(): int
    {
        return self::int('almanac.search.rerank.window', 50, 1);
    }

    public static function rerankAllowsFailures(): bool
    {
        return config('almanac.search.rerank.allow_failures', true) !== false;
    }

    public static function boostWeight(): float
    {
        $weight = config('almanac.search.boost_weight', 1.0);

        return is_numeric($weight) ? max(0.0, (float) $weight) : 1.0;
    }

    public static function maxSize(): int
    {
        return self::int('almanac.search.max_size', 20, 1);
    }

    /**
     * The page size when a search names none.
     */
    public static function defaultSize(): int
    {
        return min(10, self::maxSize());
    }

    public static function chunksPerResult(): int
    {
        return self::int('almanac.search.chunks_per_result', 3, 1);
    }

    public static function maxPassageChars(): int
    {
        return self::int('almanac.search.max_passage_chars', 2000, 1);
    }

    public static function includeBoxes(): bool
    {
        return config('almanac.search.include_boxes', true) !== false;
    }

    public static function facetSampleSize(): int
    {
        return self::int('almanac.search.facets.sample_size', 100, 1);
    }

    public static function facetSize(): int
    {
        return self::int('almanac.search.facets.size', 20, 1);
    }

    public static function facetAllSize(): int
    {
        return self::int('almanac.search.facets.all_size', 1000, 1);
    }

    /**
     * Whether search events carry the query text (a privacy choice).
     */
    public static function eventsIncludeQuery(): bool
    {
        return config('almanac.search.events.include_query', true) !== false;
    }

    /**
     * @return list<string>
     */
    public static function preprocessors(): array
    {
        $classes = config('almanac.search.preprocessors', []);

        return array_values(array_filter(is_array($classes) ? $classes : [], is_string(...)));
    }

    public static function defaultK(): int
    {
        return min(self::int('almanac.retrieve.default_k', 8, 1), self::maxK());
    }

    public static function maxK(): int
    {
        return self::int('almanac.retrieve.max_k', 30, 1);
    }

    public static function defaultTokenBudget(): int
    {
        return min(self::int('almanac.retrieve.default_token_budget', 3000, 1), self::maxTokenBudget());
    }

    public static function maxTokenBudget(): int
    {
        return self::int('almanac.retrieve.max_token_budget', 12000, 1);
    }

    public static function maxPerDocument(): int
    {
        return self::int('almanac.retrieve.max_per_document', 3, 1);
    }

    /**
     * @param  array<array-key, mixed>  $weights
     * @return array{lexical: float, semantic: float}
     */
    private static function weights(array $weights): array
    {
        $lexical = $weights['lexical'] ?? 1.0;
        $semantic = $weights['semantic'] ?? 1.0;

        return [
            'lexical' => is_numeric($lexical) ? (float) $lexical : 1.0,
            'semantic' => is_numeric($semantic) ? (float) $semantic : 1.0,
        ];
    }

    private static function int(string $key, int $default, int $min): int
    {
        $value = config($key, $default);

        return max($min, is_numeric($value) ? (int) $value : $default);
    }
}
