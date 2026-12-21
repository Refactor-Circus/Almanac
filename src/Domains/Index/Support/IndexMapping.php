<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Support;

use RefactorCircus\Almanac\Domains\Library\Services\Library;

/**
 * The create-index body of a generation (AC 37, 38): a strict mapping where
 * one index document is one chunk, the collection language analyzers, and a
 * search-time synonym analyzer per synonym set.
 */
final class IndexMapping
{
    /**
     * @return array{settings: array<string, mixed>, mappings: array<string, mixed>}
     */
    public static function for(Library $library): array
    {
        $languages = [];
        $synonymSets = [];

        foreach ($library->collections() as $collection) {
            array_push($languages, ...$collection->languages);

            if ($collection->synonyms !== null) {
                $synonymSets[] = $collection->synonyms;
            }
        }

        $languages = array_values(array_unique($languages === [] ? ['en'] : $languages));
        $primary = LanguageAnalyzers::for($languages[0]);
        $synonymSets = array_values(array_unique($synonymSets));
        sort($synonymSets);

        $passage = [
            'type' => 'text',
            'analyzer' => $primary,
            'copy_to' => ['passage_semantic'],
            'fields' => ['exact' => ['type' => 'text', 'analyzer' => 'almanac_exact']],
        ];

        foreach (array_slice($languages, 1) as $language) {
            $passage['fields'][$language] = ['type' => 'text', 'analyzer' => LanguageAnalyzers::for($language)];
        }

        $semantic = ['type' => 'semantic_text', 'inference_id' => self::semanticId(), 'chunking_settings' => ['strategy' => 'none']];
        $searchId = config('almanac.index.inference.semantic.search_id');

        if (is_string($searchId) && $searchId !== '') {
            $semantic['search_inference_id'] = $searchId;
        }

        $keyword = ['type' => 'keyword'];
        $properties = [
            'collection' => $keyword,
            'document' => $keyword,
            'slug' => $keyword,
            'version' => $keyword,
            'chunk' => $keyword,
            'kind' => $keyword,
            'language' => $keyword,
            'visibility' => $keyword,
            'principals' => $keyword,
            'title' => ['type' => 'text', 'analyzer' => $primary, 'fields' => ['keyword' => ['type' => 'keyword', 'ignore_above' => 512]]],
            'section' => ['type' => 'text', 'analyzer' => $primary],
            'passage' => $passage,
            'passage_semantic' => $semantic,
            'ordinal' => ['type' => 'integer'],
            'page_start' => ['type' => 'integer'],
            'page_end' => ['type' => 'integer'],
            'token_count' => ['type' => 'integer'],
            'body_offset' => ['type' => 'integer', 'index' => false],
            'file_url' => ['type' => 'keyword', 'index' => false],
            'blocks' => ['type' => 'object', 'enabled' => false],
            'updated_at' => ['type' => 'date'],
        ];

        foreach ($library->allFields() as $field) {
            $properties[$field->field] = ['type' => 'text', 'analyzer' => 'standard', 'fields' => ['keyword' => ['type' => 'keyword', 'ignore_above' => 256]]];
        }

        ksort($properties);

        $analysis = [
            'filter' => [
                'almanac_word_delimiter' => ['type' => 'word_delimiter_graph', 'preserve_original' => true],
            ],
            'analyzer' => [
                'almanac_exact' => ['type' => 'custom', 'tokenizer' => 'whitespace', 'filter' => ['almanac_word_delimiter', 'lowercase']],
            ],
        ];

        foreach ($synonymSets as $set) {
            $analysis['filter']['almanac_synonyms_'.$set] = ['type' => 'synonym_graph', 'synonyms_set' => $set, 'updateable' => true];
            $analysis['analyzer'][self::synonymAnalyzer($set)] = [
                'type' => 'custom',
                'tokenizer' => 'standard',
                'filter' => ['lowercase', 'almanac_synonyms_'.$set],
            ];
        }

        return [
            'settings' => ['analysis' => $analysis],
            'mappings' => ['dynamic' => 'strict', 'properties' => $properties],
        ];
    }

    /**
     * The search analyzer carrying a collection's synonym set (AC 38).
     */
    public static function synonymAnalyzer(string $set): string
    {
        return 'almanac_search_'.$set;
    }

    private static function semanticId(): string
    {
        return Pipeline::inference()['semantic'];
    }
}
