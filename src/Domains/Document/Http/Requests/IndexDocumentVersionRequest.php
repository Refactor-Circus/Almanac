<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Requests;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Document\Actions\ListDocumentVersionsAction;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentVersionResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class IndexDocumentVersionRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->document());
    }

    public function persist(): JsonResponse
    {
        /** @var Collection<int, DocumentVersionModel> $versions */
        $versions = app(ListDocumentVersionsAction::class)->execute($this->document());

        return DocumentVersionResource::collection($versions)->response();
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'));
    }
}
