<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Http\Requests;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use RefactorCircus\Almanac\Domains\Library\Support\FilterValues;
use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Support\SearchDocumentsResult;
use RefactorCircus\Almanac\Http\Requests\Request;

final class ListFilterValuesRequest extends Request
{
    public function authorize(): bool
    {
        return $this->mayRead();
    }

    /**
     * The values under the other filters already chosen, and the dates.
     */
    public function rules(): array
    {
        return Arr::only(SearchDocumentsData::rules(), ['filters', 'filters.*', 'filters.*.*', 'updated_from', 'updated_to']);
    }

    public function persist(): JsonResponse
    {
        $collection = $this->collectionNamed($this->route('collection'));

        /** @var SearchDocumentsResult $result */
        $result = app(SearchDocumentsAction::class)->execute(SearchDocumentsData::fromValidated([...$this->validated(), 'collection' => $collection->key]), $this->reader());

        return new JsonResponse(FilterValues::from($result));
    }
}
