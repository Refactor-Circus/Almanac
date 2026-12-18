<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Document\Actions\WithdrawDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class WithdrawDocumentRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->document());
    }

    public function persist(): JsonResponse
    {
        /** @var DocumentModel $document */
        $document = app(WithdrawDocumentAction::class)->execute($this->document());

        return (new DocumentResource($document))->response();
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'));
    }
}
