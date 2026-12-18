<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Mcp\Requests;

use Illuminate\Pagination\LengthAwarePaginator;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Document\Actions\ListDocumentsAction;
use RefactorCircus\Almanac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Domains\Search\Contracts\AccessScope;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class ListDocumentsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', DocumentModel::class);
    }

    protected function rules(): array
    {
        return ListDocumentsData::rules();
    }

    /**
     * Managers list every document; anyone else the published ones they may read.
     */
    protected function handle(array $validated): ResponseFactory
    {
        $access = $this->holds('manage') ? null : app(AccessScope::class)->for($this->user());

        /** @var LengthAwarePaginator<int, DocumentModel> $page */
        $page = app(ListDocumentsAction::class)->execute(ListDocumentsData::fromValidated($validated), $access);

        return DocumentResource::collection($page)->toStructuredResponse();
    }
}
