<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Document\Actions\ShowDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class ShowDocumentMcpRequest extends Request
{
    protected function rules(): array
    {
        return [
            'document' => ['required', 'string', 'max:255'],
            'collection' => ['nullable', 'string', 'max:100'],
        ];
    }

    protected function handle(array $validated): ResponseFactory
    {
        /** @var DocumentModel $document */
        $document = app(ShowDocumentAction::class)->execute($this->documentNamed($validated['document'], $validated['collection'] ?? null));

        return (new DocumentResource($document))->toStructuredResponse();
    }
}
