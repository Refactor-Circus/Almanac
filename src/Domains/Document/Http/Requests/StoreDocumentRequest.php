<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class StoreDocumentRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', DocumentModel::class);
    }

    public function rules(): array
    {
        return RegisterDocumentData::rules();
    }

    /**
     * 201 for a new document, 200 for one found by its external id or slug and updated.
     */
    public function persist(): JsonResponse
    {
        /** @var DocumentModel $document */
        $document = app(RegisterDocumentAction::class)->execute(RegisterDocumentData::fromValidated($this->validated()));

        return (new DocumentResource($document))->response()->setStatusCode($document->wasRecentlyCreated ? 201 : 200);
    }
}
