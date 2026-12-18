<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Requests;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Almanac\Domains\Document\Actions\ListDocumentsAction;
use RefactorCircus\Almanac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Http\Requests\Request;

final class IndexDocumentRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', DocumentModel::class);
    }

    public function rules(): array
    {
        return ListDocumentsData::rules();
    }

    /**
     * Managers list every document; anyone else the published ones they may read.
     */
    public function persist(): JsonResponse
    {
        $access = $this->holds('manage') ? null : app(AccessScope::class)->for($this->user());

        /** @var LengthAwarePaginator<int, DocumentModel> $page */
        $page = app(ListDocumentsAction::class)->execute(ListDocumentsData::fromValidated($this->validated()), $access);

        return DocumentResource::collection($page)->response();
    }
}
