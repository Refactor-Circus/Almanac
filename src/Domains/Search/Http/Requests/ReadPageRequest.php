<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Search\Actions\ReadDocumentAction;
use RefactorCircus\Almanac\Domains\Search\Data\ReadDocumentData;
use RefactorCircus\Almanac\Domains\Search\Support\ReadDocumentResult;
use RefactorCircus\Almanac\Http\Requests\Request;

final class ReadPageRequest extends Request
{
    public function authorize(): bool
    {
        return $this->mayRead();
    }

    /**
     * The document (its uuid, or its slug in `collection`) and the page come
     * from the path. Whether the caller may read it is the access scope's to
     * decide, as for a search: an unreadable document is not found.
     */
    protected function prepareForValidation(): void
    {
        $id = $this->route('document');
        $document = is_string($id) ? DocumentModel::query()->where('uuid', $id)->first() : null;

        $this->merge([
            'document' => $document === null ? $id : $document->slug,
            'collection' => $document === null ? $this->query('collection') : $document->collection,
            'page' => $this->route('page'),
            'chunk' => null,
            'section' => null,
        ]);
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
