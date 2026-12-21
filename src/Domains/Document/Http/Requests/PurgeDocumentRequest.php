<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Http\Requests;

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Ingest\Actions\PurgeDocumentAction;
use RefactorCircus\Almanac\Domains\Ingest\Data\PurgeDocumentData;
use RefactorCircus\Almanac\Http\Requests\Request;
use Symfony\Component\HttpFoundation\Response;

final class PurgeDocumentRequest extends Request
{
    private ?DocumentModel $resolvedDocument = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('purge', $this->document());
    }

    public function rules(): array
    {
        return PurgeDocumentData::rules();
    }

    public function persist(): Response
    {
        app(PurgeDocumentAction::class)->execute($this->document(), PurgeDocumentData::fromValidated($this->validated()));

        return new Response(status: 204);
    }

    /**
     * A deleted document can still be erased.
     */
    private function document(): DocumentModel
    {
        return $this->resolvedDocument ??= $this->documentNamed($this->route('document'), withTrashed: true);
    }
}
