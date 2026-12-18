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
use RefactorCircus\Almanac\Domains\Document\Mcp\Requests\IngestDocumentMcpRequest;
use RefactorCircus\Almanac\Domains\Document\Support\IngestOutcome;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('Ingest one document now instead of waiting for the next sweep: its stored chunks are written to search, or its file is parsed again in the background (outcome started). reparse forces a new parse; rechunk re-chunks the stored parse. Use after register-document-tool when the document must be searchable soon.')]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
final class IngestDocumentTool extends Tool
{
    public function handle(IngestDocumentMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'document' => $schema->string()->description('The document: its id, or its slug.')->required(),
            'collection' => $schema->string()->description('The collection of a slug (the default one when left out).'),
            'reparse' => $schema->boolean()->description('Parse the file again even when its version has not changed.'),
            'rechunk' => $schema->boolean()->description('Chunk the stored parse again, without parsing.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return IngestOutcome::schema($schema);
    }
}
