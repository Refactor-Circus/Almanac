<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Support\IngestOutcome;
use RefactorCircus\Almanac\Http\Requests\Request;

final class IngestDocumentRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->document());
    }

    public function rules(): array
    {
        return IngestOutcome::rules();
    }

    /**
     * 202: a started parse finishes in the background.
     */
    public function persist(): JsonResponse
    {
        return new JsonResponse(IngestOutcome::of($this->document(), $this->boolean('reparse'), $this->boolean('rechunk')), 202);
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'));
    }
}
