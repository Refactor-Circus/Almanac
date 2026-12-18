<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Services;

use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentTermModel;
use RefactorCircus\Almanac\Domains\Library\Contracts\PublicationRule;

/**
 * Publishes a document that is published, not trashed, in effect and not
 * expired, of an allowed type (the `type` taxonomy) and an allowed MIME type,
 * in a configured collection. It reads loaded relations only: a collection
 * that restricts types needs `terms` loaded, and an unloaded relation fails.
 */
final class ConfiguredPublicationRule implements PublicationRule
{
    public function __construct(private readonly Library $library) {}

    public function publishes(DocumentModel $document): bool
    {
        $collection = $this->library->find($document->collection);
        $now = Carbon::now();

        if ($collection === null
            || $document->trashed()
            || $document->status !== DocumentStatus::Published
            || ($document->effective_at !== null && $document->effective_at->isAfter($now))
            || ($document->expires_at !== null && $document->expires_at->isBefore($now->copy()->startOfDay()))) {
            return false;
        }

        if ($collection->mimes !== [] && ! in_array($document->mime_type, $collection->mimes, true)) {
            return false;
        }

        if ($collection->publishableTypes === []) {
            return true;
        }

        if (! $document->relationLoaded('terms')) {
            return false;
        }

        return $document->terms->contains(fn (DocumentTermModel $term): bool => $term->taxonomy === 'type' && in_array($term->value, $collection->publishableTypes, true));
    }
}
