<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use LogicException;
use RefactorCircus\Almanac\Domains\Search\Actions\RetrievePassagesAction;
use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Data\RetrievePassagesData;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Mcp\Tools\CollectionTool;
use RefactorCircus\Almanac\Domains\Search\Support\RetrievePassagesResult;
use RefactorCircus\Almanac\Domains\Search\Support\SearchDocumentsResult;
use RefactorCircus\Almanac\Domains\Search\Support\ToolAnswer;
use RefactorCircus\Almanac\Mcp\Requests\Request;

/**
 * A call of a collection tool: its flat, renamed inputs validated under the
 * tool's names, put back under the Data's, then the same search or
 * retrieval as the general tools.
 */
final class CollectionToolMcpRequest extends Request
{
    private ?CollectionTool $tool = null;

    public function forTool(CollectionTool $tool): self
    {
        $this->tool = $tool;

        return $this;
    }

    protected function authorize(): bool
    {
        return $this->mayRead();
    }

    protected function rules(): array
    {
        return $this->tool()->rules();
    }

    protected function handle(array $validated): ResponseFactory
    {
        $tool = $this->tool();
        $input = $tool->canonical($validated) + ['include_boxes' => false];

        if ($tool->kind === CollectionTool::SEARCH) {
            $data = SearchDocumentsData::fromValidated($input);

            /** @var SearchDocumentsResult $result */
            $result = app(SearchDocumentsAction::class)->execute($data, $this->reader());

            return ToolAnswer::search($result, $data);
        }

        $data = RetrievePassagesData::fromValidated($input);

        /** @var RetrievePassagesResult $result */
        $result = app(RetrievePassagesAction::class)->execute($data, $this->reader());

        return ToolAnswer::retrieve($result, $data);
    }

    private function tool(): CollectionTool
    {
        return $this->tool ?? throw new LogicException('A collection tool request needs its tool: call forTool() first.');
    }
}
