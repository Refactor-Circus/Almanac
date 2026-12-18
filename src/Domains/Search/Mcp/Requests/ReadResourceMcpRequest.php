<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Mcp\Requests;

use Laravel\Mcp\Response;
use RefactorCircus\Almanac\Domains\Search\Actions\ReadDocumentAction;
use RefactorCircus\Almanac\Domains\Search\Data\ReadDocumentData;
use RefactorCircus\Almanac\Domains\Search\Support\ReadDocumentResult;
use RefactorCircus\Almanac\Mcp\Requests\Request;

/**
 * Serves the `almanac://` page and chunk resources through
 * ReadDocumentAction, under the same access scope as read-document-tool.
 * The resource hands it the template's variables, decoded.
 */
final class ReadResourceMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->mayRead();
    }

    protected function rules(): array
    {
        return ReadDocumentData::rules();
    }

    protected function handle(array $validated): Response
    {
        $this->collectionNamed($validated['collection'] ?? null);

        /** @var ReadDocumentResult $result */
        $result = app(ReadDocumentAction::class)->execute(ReadDocumentData::fromValidated($validated + ['include_boxes' => false]), $this->reader());

        return Response::text((string) json_encode($result->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
