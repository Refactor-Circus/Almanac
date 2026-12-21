<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Requests;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Almanac\Domains\Document\Actions\ListDocumentChunksAction;
use RefactorCircus\Almanac\Domains\Document\Data\ListDocumentChunksData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentChunkResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class IndexDocumentChunkRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->document());
    }

    public function rules(): array
    {
        return ListDocumentChunksData::rules();
    }

    public function persist(): JsonResponse
    {
        /** @var LengthAwarePaginator<int, DocumentChunkModel> $chunks */
        $chunks = app(ListDocumentChunksAction::class)->execute($this->document(), ListDocumentChunksData::fromValidated($this->validated()));

        return DocumentChunkResource::collection($chunks)->response();
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'));
    }
}
