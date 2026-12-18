<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use RefactorCircus\Almanac\Domains\Document\Mcp\Requests\DeleteDocumentMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Delete a document: it leaves search at once and is erased after the retention period.')]
#[IsDestructive]
#[IsOpenWorld(false)]
final class DeleteDocumentTool extends Tool
{
    public function handle(DeleteDocumentMcpRequest $request): Response|ResponseFactory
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
        return [
            'deleted' => $schema->boolean()->required(),
            'document' => $schema->string()->description('The slug of the deleted document.')->required(),
            'collection' => $schema->string()->required(),
        ];
    }
}
