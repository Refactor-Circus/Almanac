<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Services;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Document\Data\OwnerData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentOwnerModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentTermModel;
use RefactorCircus\Almanac\Domains\Library\Services\Library;

/**
 * Replaces a document's owners and terms, refusing types its collection does
 * not carry and owners their resolver does not know. Called inside the
 * calling action's transaction.
 */
final class DocumentMetadata
{
    public function __construct(
        private readonly Library $library,
        private readonly OwnerResolvers $resolvers,
    ) {}

    /**
     * @param  list<OwnerData>  $owners
     */
    public function replaceOwners(DocumentModel $document, array $owners): void
    {
        $collection = $this->library->collection($document->collection);
        $rows = [];

        foreach ($owners as $index => $owner) {
            if (! in_array($owner->type, $collection->ownerTypes, true)) {
                throw ValidationException::withMessages(["owners.{$index}.type" => "The collection [{$collection->key}] has no owner type [{$owner->type}]."]);
            }

            $resolved = $this->resolvers->resolve($owner->type, $owner->key);

            $label = $owner->label ?? $resolved?->label;

            if ($label === null) {
                throw ValidationException::withMessages(["owners.{$index}.key" => "No {$owner->type} [{$owner->key}] was found."]);
            }

            $rows[$owner->type.':'.$owner->key] = ['owner_type' => $owner->type, 'owner_key' => $owner->key, 'label' => $label];

            foreach ($resolved === null ? [] : $resolved->ancestors as $ancestor) {
                if (in_array($ancestor['type'], $collection->ownerTypes, true)) {
                    $rows[$ancestor['type'].':'.$ancestor['key']] ??= ['owner_type' => $ancestor['type'], 'owner_key' => $ancestor['key'], 'label' => $ancestor['label']];
                }
            }
        }

        DocumentOwnerModel::query()->where('document_id', $document->id)->delete();

        $position = 0;

        foreach ($rows as $row) {
            DocumentOwnerModel::query()->create([...$row, 'document_id' => $document->id, 'position' => $position++]);
        }

        $document->unsetRelation('owners');
    }

    /**
     * @param  array<array-key, mixed>  $terms  Taxonomy => values.
     */
    public function replaceTerms(DocumentModel $document, array $terms): void
    {
        $collection = $this->library->collection($document->collection);

        foreach (array_keys($terms) as $taxonomy) {
            if (! in_array($taxonomy, $collection->taxonomies, true)) {
                throw ValidationException::withMessages(["terms.{$taxonomy}" => "The collection [{$collection->key}] has no taxonomy [{$taxonomy}]."]);
            }
        }

        DocumentTermModel::query()->where('document_id', $document->id)->delete();

        foreach ($terms as $taxonomy => $values) {
            foreach (array_unique(array_filter(is_array($values) ? $values : [], fn (mixed $value): bool => is_string($value) && trim($value) !== '')) as $value) {
                DocumentTermModel::query()->create(['document_id' => $document->id, 'taxonomy' => (string) $taxonomy, 'value' => trim((string) $value)]);
            }
        }

        $document->unsetRelation('terms');
    }
}
