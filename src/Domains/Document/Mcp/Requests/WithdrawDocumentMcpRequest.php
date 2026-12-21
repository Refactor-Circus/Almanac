<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Document\Actions\WithdrawDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class WithdrawDocumentMcpRequest extends Request
{
    protected function rules(): array
    {
        return [
            'document' => ['required', 'string', 'max:255'],
            'collection' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * A document the caller cannot read is not found; one it reads but may
     * not manage is refused.
     */
    protected function handle(array $validated): Response|ResponseFactory
    {
        $document = $this->documentNamed($validated['document'], $validated['collection'] ?? null);

        if (! $this->allows('update', $document)) {
            return Response::error('Unauthorized.');
        }

        /** @var DocumentModel $document */
        $document = app(WithdrawDocumentAction::class)->execute($document);

        return (new DocumentResource($document))->toStructuredResponse();
    }
}
