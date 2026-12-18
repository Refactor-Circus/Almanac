<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Support\SearchDocumentsResult;
use RefactorCircus\Almanac\Domains\Search\Support\ToolAnswer;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class SearchDocumentsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->mayRead();
    }

    protected function rules(): array
    {
        return SearchDocumentsData::rules();
    }

    /**
     * Boxes are left out unless asked for: agents rarely need them.
     */
    protected function handle(array $validated): ResponseFactory
    {
        if (isset($validated['collection'])) {
            $this->collectionNamed($validated['collection']);
        }

        $data = SearchDocumentsData::fromValidated($validated + ['include_boxes' => false]);

        /** @var SearchDocumentsResult $result */
        $result = app(SearchDocumentsAction::class)->execute($data, $this->reader());

        return ToolAnswer::search($result, $data);
    }
}
