<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RefactorCircus\Almanac\Domains\Document\Mcp\Requests\ShowDocumentMcpRequest;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Show a document: its title, collection, file URL, owners, terms, visibility, and its current version with where it is in ingest.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ShowDocumentTool extends Tool
{
    public function handle(ShowDocumentMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('The document: its id, or its slug.')->required(),
            'collection' => $schema->string()->description('The collection of a slug (the default one when left out).'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DocumentResource::structuredSchema($schema);
    }
}
