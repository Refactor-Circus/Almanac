<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RefactorCircus\Almanac\Domains\Eval\Mcp\Requests\ListEvalRunsMcpRequest;
use RefactorCircus\Almanac\Domains\Eval\Resources\EvalRunResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the runs of an eval set, newest first, with their metrics (nDCG, recall, MRR, hit and judged at k, overall and per query kind) and the settings each ran with.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListEvalRunsTool extends Tool
{
    public function handle(ListEvalRunsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'set' => $schema->string()->description('The eval set\'s slug.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'data' => $schema->array()->items($schema->object(EvalRunResource::schema($schema)))->required(),
            'set' => $schema->string()->required(),
            'primary_metric' => $schema->string()->description('The metric the alias gate decides on.')->required(),
        ];
    }
}
