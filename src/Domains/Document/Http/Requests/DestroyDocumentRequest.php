<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Requests;

use RefactorCircus\Almanac\Domains\Document\Actions\DeleteDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Http\Requests\Request;
use Symfony\Component\HttpFoundation\Response;

final class DestroyDocumentRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->document());
    }

    public function persist(): Response
    {
        app(DeleteDocumentAction::class)->execute($this->document());

        return new Response(status: 204);
    }

    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'));
    }
}
