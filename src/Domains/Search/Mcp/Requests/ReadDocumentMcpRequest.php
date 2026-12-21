<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Search\Actions\ReadDocumentAction;
use RefactorCircus\Almanac\Domains\Search\Data\ReadDocumentData;
use RefactorCircus\Almanac\Domains\Search\Support\ReadDocumentResult;
use RefactorCircus\Almanac\Domains\Search\Support\ToolAnswer;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class ReadDocumentMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->mayRead();
    }

    protected function rules(): array
    {
        return ReadDocumentData::rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        if (isset($validated['collection'])) {
            $this->collectionNamed($validated['collection']);
        }

        /** @var ReadDocumentResult $result */
        $result = app(ReadDocumentAction::class)->execute(ReadDocumentData::fromValidated($validated + ['include_boxes' => false]), $this->reader());

        return ToolAnswer::read($result);
    }
}
