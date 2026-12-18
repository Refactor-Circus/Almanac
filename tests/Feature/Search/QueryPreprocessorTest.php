<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Contracts\QueryPreprocessor;
use RefactorCircus\Almanac\Domains\Search\Contracts\SearchInput;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;
use RefactorCircus\Keystone\Testing\FakePermissions;

/**
 * @return array<string, mixed>
 */
function searchAs(string $query, string $mode = 'lexical'): array
{
    return app(SearchDocumentsAction::class)
        ->execute(new SearchDocumentsData(query: $query, mode: RetrievalMode::from($mode)), member(permissions: FakePermissions::install()))
        ->toArray();
}

it('normalises the query and reports what ran when it changed', function (): void {
    $result = searchAs("  ｂａｃｋ\u{200B}check   valve ");

    expect($this->search->searchBodies()[0]['retriever']['standard']['query']['bool']['must'][0]['multi_match']['query'])->toBe('backcheck valve')
        ->and($result['interpreted'])->toBe(['query' => 'backcheck valve', 'phrases' => [], 'filters' => [], 'boosts' => [], 'mode' => 'lexical']);
});

it('leaves interpreted out when nothing changed', function (): void {
    expect(searchAs('backcheck valve'))->not->toHaveKey('interpreted');
});

it('turns quoted text into a required exact phrase in both retrievers', function (): void {
    $result = searchAs('adjust "BC valve" closer', 'hybrid');
    [$lexical, $semantic] = $this->search->searchBodies()[0]['retriever']['rrf']['retrievers'];

    expect($lexical['standard']['query']['bool']['must'])->toBe([
        ['multi_match' => ['query' => 'adjust BC valve closer', 'fields' => ['title^2', 'section^1.5', 'passage', 'passage.exact^2']]],
        ['match_phrase' => ['passage.exact' => 'BC valve']],
    ])
        ->and($semantic['standard']['query']['bool']['must'][1])->toBe(['match_phrase' => ['passage.exact' => 'BC valve']])
        ->and($result['interpreted']['phrases'])->toBe(['BC valve']);
});

it('runs host preprocessors in order, which may switch the mode or add filters', function (): void {
    config()->set('almanac.search.preprocessors', [SwitchesToSemanticForQuestions::class]);

    $result = searchAs('how do I adjust the backcheck?');

    expect($this->search->searchBodies()[0]['retriever']['standard']['query']['bool']['must'][0])->toHaveKey('semantic')
        ->and($result['interpreted'])->toMatchArray(['mode' => 'semantic', 'filters' => ['type' => ['Instructions']]]);
});

it('refuses a preprocessor that does not implement the contract', function (): void {
    config()->set('almanac.search.preprocessors', [stdClass::class]);

    searchAs('backcheck');
})->throws(ConfigurationException::class, 'almanac.search.preprocessors');

final class SwitchesToSemanticForQuestions implements QueryPreprocessor
{
    public function process(SearchInput $input): SearchInput
    {
        return str_ends_with((string) $input->query, '?')
            ? $input->with(['mode' => RetrievalMode::Semantic, 'filters' => [...$input->filters, 'type' => ['Instructions']]])
            : $input;
    }
}
