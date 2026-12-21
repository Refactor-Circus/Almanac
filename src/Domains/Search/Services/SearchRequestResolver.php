<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Services;

use Illuminate\Contracts\Container\Container;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Library\Enums\FieldMode;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;
use RefactorCircus\Almanac\Domains\Library\Support\Field;
use RefactorCircus\Almanac\Domains\Search\Contracts\QueryPreprocessor;
use RefactorCircus\Almanac\Domains\Search\Contracts\SearchInput;
use RefactorCircus\Almanac\Domains\Search\Support\SearchRequest;
use RefactorCircus\Almanac\Domains\Search\Support\SearchSettings;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;

/**
 * Runs the query preprocessors (AC 56) and resolves a search input against
 * the library: the collection, the filter and boost fields it names (an
 * unknown key is refused under its own key), the mode and whether to
 * rerank (a request may turn reranking off, never on, B-06).
 */
final class SearchRequestResolver
{
    public function __construct(
        private readonly Library $library,
        private readonly Container $container,
    ) {}

    /**
     * Run the preprocessors in their configured order.
     *
     * @template T of SearchInput
     *
     * @param  T  $input
     * @return T
     */
    public function preprocess(SearchInput $input): SearchInput
    {
        foreach (SearchSettings::preprocessors() as $class) {
            $preprocessor = $this->container->make($class);

            if (! $preprocessor instanceof QueryPreprocessor) {
                throw ConfigurationException::forEntry('almanac.search.preprocessors', 'list classes implementing '.QueryPreprocessor::class);
            }

            $input = $preprocessor->process($input);
        }

        return $input;
    }

    public function resolve(SearchInput $input, ?SearchInput $original = null): SearchRequest
    {
        $collection = $this->library->collection($input->collection);
        $fields = $this->library->fieldsOf($collection);
        $rerank = SearchSettings::rerankEnabled() && $input->rerank !== false;

        if ($rerank) {
            SearchSettings::rerankInferenceId();
        }

        $interpreted = $original === null || $original->interpretation() === $input->interpretation() ? null : $input->interpretation();
        $query = $input->query === null || trim($input->query) === '' ? null : $input->query;

        return new SearchRequest(
            collection: $collection,
            query: $query,
            phrases: array_values(array_filter($input->phrases, fn (string $phrase): bool => trim($phrase) !== '')),
            filters: $this->fields($fields, $input->filters, FieldMode::Filter, 'filters'),
            boosts: $this->fields($fields, $input->boosts, FieldMode::Boost, 'boosts'),
            updatedFrom: $input->updatedFrom,
            updatedTo: $input->updatedTo,
            mode: $input->mode ?? SearchSettings::mode(),
            rerank: $rerank && $query !== null,
            highlight: $input->highlight,
            includeBoxes: $input->includeBoxes ?? SearchSettings::includeBoxes(),
            languages: $this->extraLanguages($collection),
            interpreted: $interpreted,
        );
    }

    /**
     * The collection's filter or boost fields the request names, by key;
     * a key the collection does not carry, or carries in the other mode,
     * is refused under `{input}.{key}`.
     *
     * @param  array<string, Field>  $fields
     * @param  array<string, list<string>>  $requested
     * @return array<string, array{field: Field, values: list<string>}>
     */
    private function fields(array $fields, array $requested, FieldMode $mode, string $input): array
    {
        $resolved = [];

        foreach ($requested as $name => $values) {
            $field = $fields[$name] ?? null;

            foreach ($field === null ? $fields : [] as $candidate) {
                if ($candidate->parameter === $name) {
                    $field = $candidate;
                }
            }

            if ($field === null) {
                throw ValidationException::withMessages([$input.'.'.$name => "The collection has no owner type or taxonomy [{$name}]."]);
            }

            if ($field->mode !== $mode) {
                throw ValidationException::withMessages([$input.'.'.$name => $mode === FieldMode::Filter
                    ? "[{$name}] boosts and never filters; pass it under boosts."
                    : "[{$name}] filters; pass it under filters."]);
            }

            $values = array_values(array_unique(array_filter(array_map(trim(...), $values), fn (string $value): bool => $value !== '')));

            if ($values !== []) {
                $resolved[$field->key] = ['field' => $field, 'values' => [...($resolved[$field->key]['values'] ?? []), ...$values]];
            }
        }

        return $resolved;
    }

    /**
     * The collection's languages the index keeps as `passage.{lang}`
     * subfields: every one but the index's primary language (AC 37).
     *
     * @return list<string>
     */
    private function extraLanguages(Collection $collection): array
    {
        $primary = null;

        foreach ($this->library->collections() as $candidate) {
            $primary = $candidate->languages[0];

            break;
        }

        return array_values(array_filter($collection->languages, fn (string $language): bool => $language !== ($primary ?? 'en')));
    }
}
