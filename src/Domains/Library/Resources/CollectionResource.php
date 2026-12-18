<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;
use RefactorCircus\Almanac\Domains\Library\Support\Field;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A collection as callers see it: what it holds and the filters it takes.
 *
 * @mixin Collection
 */
final class CollectionResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'collection' => $schema->string()->description('The key to search it by.')->required(),
            'label' => $schema->string()->required(),
            'kind' => $schema->string()->enum(['documents', 'directory'])->required(),
            'languages' => $schema->array()->items($schema->string())->required(),
            'default' => $schema->boolean()->description('Whether a search naming no collection searches this one.')->required(),
            'filters' => $schema->array()->items($schema->object([
                'key' => $schema->string()->description('The key facets and results use.')->required(),
                'parameter' => $schema->string()->description('The name to filter or boost by.')->required(),
                'label' => $schema->string()->required(),
                'type' => $schema->string()->enum(['owner', 'taxonomy'])->required(),
                'mode' => $schema->string()->enum(['filter', 'boost'])->description('filter restricts results; boost ranks values higher and never excludes.')->required(),
            ]))->required(),
            'tool' => $schema->string()->nullable()->description('The MCP tool fixed to this collection, if any.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Collection $collection */
        $collection = $this->resource;
        $library = app(Library::class);
        $tool = $collection->tool;

        return [
            'collection' => $collection->key,
            'label' => $collection->label,
            'kind' => $collection->kind->value,
            'languages' => $collection->languages,
            'default' => $library->defaultCollection() === $collection->key,
            'filters' => array_values(array_map(fn (Field $field): array => [
                'key' => $field->key,
                'parameter' => $field->parameter,
                'label' => $field->label,
                'type' => $field->isOwner ? 'owner' : 'taxonomy',
                'mode' => $field->mode->value,
            ], $library->fieldsOf($collection))),
            'tool' => $tool === null ? null : (is_string($tool['name'] ?? null) && $tool['name'] !== '' ? $tool['name'] : (is_string($tool['kind'] ?? null) ? $tool['kind'] : 'retrieve').'-'.$collection->key.'-tool'),
        ];
    }
}
