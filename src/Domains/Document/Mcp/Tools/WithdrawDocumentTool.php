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
use RefactorCircus\Almanac\Domains\Document\Mcp\Requests\WithdrawDocumentMcpRequest;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Withdraw a document: it leaves search at once and its record stays, so registering it as published again brings it back.')]
#[IsDestructive]
#[IsIdempotent]
#[IsOpenWorld(false)]
final class WithdrawDocumentTool extends Tool
{
    public function handle(WithdrawDocumentMcpRequest $request): Response|ResponseFactory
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
