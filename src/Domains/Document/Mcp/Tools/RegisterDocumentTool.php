<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use RefactorCircus\Almanac\Domains\Document\Mcp\Requests\RegisterDocumentMcpRequest;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Almanac\Domains\Document\Support\RegisterDocumentSchema;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Register a document in a collection, or update the one with the same external id (or slug): its title, where its file is (url, disk, tarmac or inline), owners, terms and visibility. A changed version makes the next ingest parse it again; ingest-document-tool starts that now.')]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
final class RegisterDocumentTool extends Tool
{
    public function handle(RegisterDocumentMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return RegisterDocumentSchema::input($schema);
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            ...DocumentResource::structuredSchema($schema),
            'created' => $schema->boolean()->description('Whether the document is new, rather than updated.')->required(),
        ];
    }
}
