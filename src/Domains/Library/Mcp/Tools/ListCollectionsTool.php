<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RefactorCircus\Almanac\Domains\Library\Mcp\Requests\ListCollectionsMcpRequest;
use RefactorCircus\Almanac\Domains\Library\Resources\CollectionResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List the collections of the library, the filters each one takes (by parameter, and whether it filters or boosts), and which one a search naming none uses.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListCollectionsTool extends Tool
{
    public function handle(ListCollectionsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return CollectionResource::collectionSchema($schema);
    }
}
