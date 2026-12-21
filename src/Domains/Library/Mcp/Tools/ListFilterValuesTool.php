<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RefactorCircus\Almanac\Domains\Library\Mcp\Requests\ListFilterValuesMcpRequest;
use RefactorCircus\Almanac\Domains\Library\Support\FilterValues;
use RefactorCircus\Keystone\Mcp\Tool;

#[Description(
    'List the values each filter of a collection holds (manufacturers, document types, topics...), with how many documents carry each. '.
    'Call it before filtering by a name you have not seen in a result, and filter with the values exactly as listed. '.
    'Pass the filters already chosen to see the values that remain.',
)]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListFilterValuesTool extends Tool
{
    public function handle(ListFilterValuesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'collection' => $schema->string()->description('The collection (the default one when left out); list-collections-tool lists them.'),
            'filters' => $schema->object()->description('Filters already chosen, by filter: a filter\'s own values are still all listed.'),
            'updated_from' => $schema->string()->description('Only documents updated on or after this date (ISO 8601).'),
            'updated_to' => $schema->string()->description('Only documents updated on or before this date (ISO 8601).'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return FilterValues::schema($schema);
    }
}
