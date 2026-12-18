<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class RegisterDocumentMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', DocumentModel::class);
    }

    protected function rules(): array
    {
        return RegisterDocumentData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        /** @var DocumentModel $document */
        $document = app(RegisterDocumentAction::class)->execute(RegisterDocumentData::fromValidated($validated));

        return (new DocumentResource($document))->additional(['created' => $document->wasRecentlyCreated])->toStructuredResponse();
    }
}
