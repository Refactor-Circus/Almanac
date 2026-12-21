<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RefactorCircus\Almanac\Domains\Document\Data\ListDocumentsData;
use RefactorCircus\Almanac\Domains\Document\Mcp\Requests\ListDocumentsMcpRequest;
use RefactorCircus\Almanac\Domains\Document\Resources\DocumentResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description('List registered documents, most recently changed first: managers see every document with its status and version; anyone else the published documents they may read. To find documents on a subject, use search-documents-tool.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListDocumentsTool extends Tool
{
    public function handle(ListDocumentsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'collection' => $schema->string()->description('Only this collection.'),
            'status' => $schema->string()->enum(['draft', 'published', 'withdrawn'])->description('Only documents with this status.'),
            'visibility' => $schema->string()->enum(['public', 'internal', 'restricted'])->description('Only documents with this visibility.'),
            'query' => $schema->string()->description('A fragment of the title or slug.'),
            ...ListDocumentsData::pagination()->schema($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DocumentResource::collectionSchema($schema, ListDocumentsData::pagination());
    }
}
