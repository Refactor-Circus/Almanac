<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Library\Enums\FieldMode;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Search\Enums\Expansion;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrieveFormat;

/**
 * The input schemas of the search, retrieve and read tools: the same
 * fields their Data rules validate. The filter and boost objects name every
 * configured owner type and taxonomy by its parameter, so an agent sees
 * which it can use.
 */
final class ToolInputs
{
    /**
     * @return array<string, Type>
     */
    public static function search(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('What to look for. Leave it out to list the documents the filters match.'),
            ...self::shared($schema),
            'page' => $schema->integer()->min(1)->description('The page of results, from 1.'),
            'size' => $schema->integer()->min(1)->max(SearchSettings::maxSize())->description('Documents per page, at most '.SearchSettings::maxSize().'.'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public static function retrieve(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('The question to gather evidence for.')->required(),
            ...self::shared($schema),
            ...self::retrieval($schema),
        ];
    }

    /**
     * The retrieval limits, expansion and format.
     *
     * @return array<string, Type>
     */
    public static function retrieval(JsonSchema $schema): array
    {
        return [
            'top_k' => $schema->integer()->min(1)->max(SearchSettings::maxK())->description('The most passages to return (default '.SearchSettings::defaultK().').'),
            'max_per_document' => $schema->integer()->min(1)->max(50)->description('The most passages from one document (default '.SearchSettings::maxPerDocument().').'),
            'token_budget' => $schema->integer()->min(1)->max(SearchSettings::maxTokenBudget())->description('Passages are added in rank order until the next would exceed this (default '.SearchSettings::defaultTokenBudget().').'),
            'expand' => $schema->string()->enum(array_column(Expansion::cases(), 'value'))->description('neighbors adds the chunks either side of each match; section returns its whole section, within the budget.'),
            'format' => $schema->string()->enum(array_column(RetrieveFormat::cases(), 'value'))->description('context adds one string of the passages under [n] markers with a numbered source list.'),
        ];
    }

    /**
     * @return array<string, Type>
     */
    public static function read(JsonSchema $schema): array
    {
        return [
            'chunk' => $schema->string()->description('A passage\'s chunk key, to read it with its neighbours.'),
            'document' => $schema->string()->description('A document slug, with page or section.'),
            'collection' => $schema->string()->description('The document\'s collection (the default one when left out).'),
            'page' => $schema->integer()->min(1)->description('A page to read, with before and after counting pages.'),
            'section' => $schema->array()->items($schema->string())->description('A section path to read, outermost heading first.'),
            'before' => $schema->integer()->min(0)->max(3)->description('Chunks (or, with page, pages) to add before.'),
            'after' => $schema->integer()->min(0)->max(3)->description('Chunks (or, with page, pages) to add after.'),
            'search_id' => $schema->string()->description('The search_id of the search or retrieval that led here.'),
        ];
    }

    /**
     * What a search and a retrieval share.
     *
     * @return array<string, Type>
     */
    private static function shared(JsonSchema $schema): array
    {
        return [
            'collection' => $schema->string()->description('The collection to search (the default one when left out); list-collections-tool lists them.'),
            'filters' => self::fields($schema, FieldMode::Filter)->description('Values to restrict to, by filter; values of one filter are alternatives. Use values list-filter-values-tool gave.'),
            'boosts' => self::fields($schema, FieldMode::Boost)->description('Values to rank higher, by boost field; they never exclude.'),
            'updated_from' => $schema->string()->description('Only documents updated on or after this date (ISO 8601).'),
            'updated_to' => $schema->string()->description('Only documents updated on or before this date (ISO 8601).'),
            'mode' => $schema->string()->enum(array_column(RetrievalMode::cases(), 'value'))->description('Override the retrieval mode; hybrid by default.'),
            'rerank' => $schema->boolean()->description('false turns reranking off when it is on; it cannot turn it on.'),
        ];
    }

    /**
     * An object with one list of strings per field of the mode, by parameter.
     */
    private static function fields(JsonSchema $schema, FieldMode $mode): Type
    {
        $properties = [];

        foreach (app(Library::class)->allFields() as $field) {
            if ($field->mode === $mode) {
                $properties[$field->parameter] = $schema->array()->items($schema->string())->description($field->label);
            }
        }

        return $schema->object($properties);
    }
}
