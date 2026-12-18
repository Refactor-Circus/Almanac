<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Support\SearchDocumentsResult;
use RefactorCircus\Almanac\Http\Requests\Request;

final class SearchDocumentsRequest extends Request
{
    public function authorize(): bool
    {
        return $this->mayRead();
    }

    public function rules(): array
    {
        return SearchDocumentsData::rules();
    }

    public function persist(): JsonResponse
    {
        /** @var SearchDocumentsResult $result */
        $result = app(SearchDocumentsAction::class)->execute(SearchDocumentsData::fromValidated($this->validated()), $this->reader());

        return new JsonResponse($result->toArray());
    }
}
