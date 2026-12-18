<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Search\Actions\RetrievePassagesAction;
use RefactorCircus\Almanac\Domains\Search\Data\RetrievePassagesData;
use RefactorCircus\Almanac\Domains\Search\Support\RetrievePassagesResult;
use RefactorCircus\Almanac\Domains\Search\Support\ToolAnswer;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class RetrievePassagesMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->mayRead();
    }

    protected function rules(): array
    {
        return RetrievePassagesData::rules();
    }

    /**
     * Boxes are left out unless asked for: agents rarely need them.
     */
    protected function handle(array $validated): ResponseFactory
    {
        if (isset($validated['collection'])) {
            $this->collectionNamed($validated['collection']);
        }

        $data = RetrievePassagesData::fromValidated($validated + ['include_boxes' => false]);

        /** @var RetrievePassagesResult $result */
        $result = app(RetrievePassagesAction::class)->execute($data, $this->reader());

        return ToolAnswer::retrieve($result, $data);
    }
}
