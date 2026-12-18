<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use RefactorCircus\Almanac\Domains\Index\Support\IndexMapping;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;
use RefactorCircus\Stretch\Domains\Query\Builders\RetrieverBuilder;
use RefactorCircus\Stretch\Domains\Query\Enums\Normalizer;

/**
 * The first-stage retriever of a search (AC 46-48), composed with Stretch's
 * RetrieverBuilder: (weighted) `rrf`, `linear` and the
 * `text_similarity_reranker` around either. It only builds the body; the
 * SearchClient adapter still sends it. The filters ScopedQuery gave go in
 * the compound retriever's `filter` (none sends no key), or a standard
 * retriever's `bool.filter`, so they pre-filter the lexical and the
 * semantic candidates alike.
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

        return (new RetrieverBuilder)->textSimilarityReranker(
            $retriever,
            field: 'passage',
            inferenceText: (string) $request->query,
            inferenceId: SearchSettings::rerankInferenceId(),
            rankWindowSize: SearchSettings::rerankWindow(),
        );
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
        $builder = new RetrieverBuilder;
        $weights = SearchSettings::rrfWeights();
        $lexical = ['standard' => ['query' => self::lexical($request)]];
        $semantic = ['standard' => ['query' => self::semantic($request)]];

        return $builder->rrf(
            $weights === null ? [$lexical, $semantic] : [
                $builder->weighted($lexical, $weights['lexical']),
                $builder->weighted($semantic, $weights['semantic']),
            ],
            rankWindowSize: SearchSettings::rankWindow(),
            rankConstant: SearchSettings::rankConstant(),
            filter: $filters,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $filters
     * @return array<string, mixed>
     */
    private static function linear(SearchRequest $request, array $filters): array
    {
        $builder = new RetrieverBuilder;
        $weights = SearchSettings::linearWeights();
        $normalizer = Normalizer::tryFrom(SearchSettings::linearNormalizer())
            ?? throw ConfigurationException::forEntry('almanac.search.linear.normalizer', 'use none, minmax or l2_norm');

        return $builder->linear(
            [
                $builder->weighted(['standard' => ['query' => self::lexical($request)]], $weights['lexical'], $normalizer),
                $builder->weighted(['standard' => ['query' => self::semantic($request)]], $weights['semantic'], $normalizer),
            ],
            rankWindowSize: SearchSettings::rankWindow(),
            filter: $filters,
        );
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
