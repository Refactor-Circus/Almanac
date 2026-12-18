<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use RefactorCircus\Almanac\Domains\Index\Support\IndexMapping;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;

/**
 * The first-stage retriever of a search, built as a plain array (AC 46-48).
 * Stretch's RetrieverBuilder offers only standard, knn and plain rrf, so the
 * weighted `rrf`, `linear` and `text_similarity_reranker` bodies are built
 * here (AC 93, B-15). The filters ScopedQuery gave go in the compound
 * retriever's `filter`, or a standard retriever's `bool.filter`, so they
 * pre-filter the lexical and the semantic candidates alike.
 */
final class RetrieverBody
{
    /**
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    public static function for(SearchRequest $request, array $filters): array
    {
        $retriever = match ($request->mode) {
            RetrievalMode::Lexical => ['standard' => ['query' => self::filtered(self::lexical($request), $filters)]],
            RetrievalMode::Semantic => ['standard' => ['query' => self::filtered(self::semantic($request), $filters)]],
            RetrievalMode::Hybrid => self::rrf($request, $filters),
            RetrievalMode::Linear => self::linear($request, $filters),
        };

        if (! $request->rerank) {
            return $retriever;
        }

        return ['text_similarity_reranker' => [
            'retriever' => $retriever,
            'field' => 'passage',
            'inference_id' => SearchSettings::rerankInferenceId(),
            'inference_text' => (string) $request->query,
            'rank_window_size' => SearchSettings::rerankWindow(),
        ]];
    }

    /**
     * BM25 over the title, section and passage (with its exact and extra
     * language subfields), the quoted phrases required, the boosts adding
     * score.
     *
     * @return array<string, mixed>
     */
    public static function lexical(SearchRequest $request): array
    {
        $fields = ['title^2', 'section^1.5', 'passage', 'passage.exact^2'];

        foreach ($request->languages as $language) {
            $fields[] = 'passage.'.$language;
        }

        $match = ['query' => (string) $request->query, 'fields' => $fields];

        if ($request->collection->synonyms !== null) {
            $match['analyzer'] = IndexMapping::synonymAnalyzer($request->collection->synonyms);
        }

        return self::bool([['multi_match' => $match], ...self::phrases($request)], self::boosts($request));
    }

    /**
     * The semantic field, with the same phrases and boosts.
     *
     * @return array<string, mixed>
     */
    public static function semantic(SearchRequest $request): array
    {
        return self::bool([['semantic' => ['field' => 'passage_semantic', 'query' => (string) $request->query]], ...self::phrases($request)], self::boosts($request));
    }

    /**
     * The highlighter on `passage` (AC 57); fragments outside the body are
     * dropped when the passage is built.
     *
     * @return array<string, mixed>
     */
    public static function highlight(): array
    {
        return ['fields' => ['passage' => ['type' => 'unified', 'number_of_fragments' => 2, 'fragment_size' => 150]]];
    }

    /**
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    private static function rrf(SearchRequest $request, array $filters): array
    {
        $weights = SearchSettings::rrfWeights();
        $retrievers = [
            ['standard' => ['query' => self::lexical($request)]],
            ['standard' => ['query' => self::semantic($request)]],
        ];

        if ($weights !== null) {
            $retrievers = [
                ['retriever' => $retrievers[0], 'weight' => $weights['lexical']],
                ['retriever' => $retrievers[1], 'weight' => $weights['semantic']],
            ];
        }

        return ['rrf' => [
            'retrievers' => $retrievers,
            'filter' => $filters,
            'rank_window_size' => SearchSettings::rankWindow(),
            'rank_constant' => SearchSettings::rankConstant(),
        ]];
    }

    /**
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    private static function linear(SearchRequest $request, array $filters): array
    {
        $weights = SearchSettings::linearWeights();
        $normalizer = SearchSettings::linearNormalizer();

        return ['linear' => [
            'retrievers' => [
                ['retriever' => ['standard' => ['query' => self::lexical($request)]], 'weight' => $weights['lexical'], 'normalizer' => $normalizer],
                ['retriever' => ['standard' => ['query' => self::semantic($request)]], 'weight' => $weights['semantic'], 'normalizer' => $normalizer],
            ],
            'filter' => $filters,
            'rank_window_size' => SearchSettings::rankWindow(),
        ]];
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    private static function filtered(array $query, array $filters): array
    {
        $query['bool']['filter'] = $filters;

        return $query;
    }

    /**
     * @param  list<array<string, mixed>>  $must
     * @param  list<array<string, mixed>>  $should
     * @return array{bool: array<string, mixed>}
     */
    private static function bool(array $must, array $should): array
    {
        return ['bool' => $should === [] ? ['must' => $must] : ['must' => $must, 'should' => $should]];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function phrases(SearchRequest $request): array
    {
        return array_map(fn (string $phrase): array => ['match_phrase' => ['passage.exact' => $phrase]], $request->phrases);
    }

    /**
     * Each boost value matches its owner field and the passage, word for
     * word, at `search.boost_weight`; a weight of 0 sends nothing (AC 47).
     *
     * @return list<array<string, mixed>>
     */
    private static function boosts(SearchRequest $request): array
    {
        $weight = SearchSettings::boostWeight();

        if ($weight <= 0.0) {
            return [];
        }

        $should = [];

        foreach ($request->boosts as $boost) {
            foreach ($boost['values'] as $value) {
                foreach ([$boost['field']->field, 'passage'] as $field) {
                    $should[] = ['match' => [$field => ['query' => $value, 'operator' => 'and', 'boost' => $weight]]];
                }
            }
        }

        return $should;
    }
}
