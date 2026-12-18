<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Search\Actions\ReadDocumentAction;
use RefactorCircus\Almanac\Domains\Search\Data\ReadDocumentData;
use RefactorCircus\Almanac\Domains\Search\Support\ReadDocumentResult;
use RefactorCircus\Almanac\Http\Requests\Request;

final class ReadChunkRequest extends Request
{
    public function authorize(): bool
    {
        return $this->mayRead();
    }

    /**
     * The chunk comes from the path; the neighbours and the search id from
     * the query.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['chunk' => $this->route('chunk'), 'document' => null, 'page' => null, 'section' => null]);
    }

    public function rules(): array
    {
        return ReadDocumentData::rules();
    }

    public function persist(): JsonResponse
    {
        /** @var ReadDocumentResult $result */
        $result = app(ReadDocumentAction::class)->execute(ReadDocumentData::fromValidated($this->validated()), $this->reader());

        return new JsonResponse($result->toArray());
    }
}
