<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Actions;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentRegisteredActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentRegisteringActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentRegisteringFailedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Document\Services\DocumentMetadata;
use RefactorCircus\Almanac\Domains\Document\Services\VersionKeys;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Create or update a document. A changed content version key creates a
 * `pending` version (and supersedes an older pending one), which the next
 * ingest parses; metadata changes create none.
 */
final class RegisterDocumentAction extends Action
{
    public function __construct(
        private readonly Library $library,
        private readonly DocumentMetadata $metadata,
        private readonly VersionKeys $versions,
    ) {}

    protected function handle(RegisterDocumentData $data): DocumentModel
    {
        DocumentRegisteringActionEvent::dispatch($data);

        try {
            $document = Tables::db()->transaction(fn (): DocumentModel => $this->perform($data));
        } catch (Throwable $exception) {
            DocumentRegisteringFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        DocumentRegisteredActionEvent::dispatch($document);

        return $document->refresh();
    }

    private function perform(RegisterDocumentData $data): DocumentModel
    {
        $collection = $this->library->collection($data->collection);
        $visibility = $data->visibility ?? $collection->visibilityDefault;

        if (! $collection->allows($visibility)) {
            throw ValidationException::withMessages(['visibility' => "The collection [{$collection->key}] does not allow {$visibility->value} documents."]);
        }

        $document = $this->existing($data) ?? new DocumentModel;

        if ($document->exists && $document->collection !== $data->collection) {
            throw ValidationException::withMessages(['collection' => "The document [{$data->externalSource}:{$data->externalId}] belongs to the collection [{$document->collection}]."]);
        }

        $document->fill([
            'collection' => $data->collection,
            'slug' => $data->slug,
            'title' => $data->title,
            'description' => $data->description,
            'language' => $data->language ?? $document->language ?? $collection->defaultLanguage(),
            'source_type' => $data->sourceType,
            'source_url' => $data->sourceUrl,
            'source_disk' => $data->sourceDisk,
            'source_path' => $data->sourcePath,
            'tarmac_document_uuid' => $data->tarmacDocument,
            'public_url' => $data->publicUrl,
            'mime_type' => $data->mimeType,
            'status' => $data->status,
            'visibility' => $visibility,
            'principals' => array_values(array_unique($data->principals)),
            'effective_at' => $data->effectiveAt,
            'expires_at' => $data->expiresAt,
            'source_updated_at' => $data->sourceUpdatedAt,
            'external_source' => $data->externalSource,
            'external_id' => $data->externalId,
            'meta' => $data->meta,
        ]);

        if ($document->trashed()) {
            $document->restore();
        }

        $document->save();

        if (is_array($data->owners)) {
            $this->metadata->replaceOwners($document, $data->owners);
        }

        if (is_array($data->terms)) {
            $this->metadata->replaceTerms($document, $data->terms);
        }

        $key = $this->versions->for($document, $data->version);

        if ($key !== $document->version_key || $document->currentVersion() === null) {
            DocumentVersionModel::query()
                ->where('document_id', $document->id)
                ->where('status', VersionStatus::Pending->value)
                ->update(['status' => VersionStatus::Superseded->value]);

            DocumentVersionModel::query()->create([
                'document_id' => $document->id,
                'version_key' => $key,
                'tarmac_document_uuid' => $document->tarmac_document_uuid,
                'status' => VersionStatus::Pending,
            ]);

            $document->forceFill(['version_key' => $key])->save();
        }

        return $document;
    }

    private function existing(RegisterDocumentData $data): ?DocumentModel
    {
        $query = DocumentModel::withTrashed();

        if ($data->externalSource !== null && $data->externalId !== null) {
            return $query->where('external_source', $data->externalSource)->where('external_id', $data->externalId)->first();
        }

        return $query->where('collection', $data->collection)->where('slug', $data->slug)->first();
    }
}
