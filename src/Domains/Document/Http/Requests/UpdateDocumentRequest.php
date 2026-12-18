<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Document\Actions\UpdateDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\UpdateDocumentData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class UpdateDocumentRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->document());
    }

    public function rules(): array
    {
        return UpdateDocumentData::rules();
    }

    public function persist(): JsonResponse
    {
        /** @var DocumentModel $document */
        $document = app(UpdateDocumentAction::class)->execute($this->document(), UpdateDocumentData::fromValidated($this->validated()));

        return (new DocumentResource($document))->response();
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'));
    }
}
