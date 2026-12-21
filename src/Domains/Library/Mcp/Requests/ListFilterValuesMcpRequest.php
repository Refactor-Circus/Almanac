<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Mcp\Requests;

use Illuminate\Support\Arr;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Library\Support\FilterValues;
use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Support\SearchDocumentsResult;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class ListFilterValuesMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->mayRead();
    }

    protected function rules(): array
    {
        return Arr::only(SearchDocumentsData::rules(), ['collection', 'filters', 'filters.*', 'filters.*.*', 'updated_from', 'updated_to']);
    }

    protected function handle(array $validated): ResponseFactory
    {
        $collection = $this->collectionNamed($validated['collection'] ?? app(Library::class)->defaultCollection());

        /** @var SearchDocumentsResult $result */
        $result = app(SearchDocumentsAction::class)->execute(SearchDocumentsData::fromValidated([...$validated, 'collection' => $collection->key, 'query' => null]), $this->reader());
        $payload = FilterValues::from($result);
        $counts = array_map(fn (string $key, array $values): string => $key.' ('.count($values).')', array_keys($payload['facets']), $payload['facets']);

        return Response::make([
            Response::text('Filter values in '.$collection->key.': '.($counts === [] ? 'the collection has no filters' : implode(', ', $counts)).'. Use the values exactly as listed.'),
            ...Response::structured($payload)->responses()->all(),
        ])->withStructuredContent($payload);
    }
}
