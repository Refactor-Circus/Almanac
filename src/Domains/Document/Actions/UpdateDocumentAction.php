<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Actions;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Document\Data\UpdateDocumentData;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentUpdatedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentUpdatingActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentUpdatingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Services\DocumentMetadata;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Data\Missing;
use Throwable;

/**
 * Change a document's metadata: only what was sent. The next ingest carries
 * the change to the index without re-embedding (AC 27).
 */
final class UpdateDocumentAction extends Action
{
    public function __construct(
        private readonly Library $library,
        private readonly DocumentMetadata $metadata,
    ) {}

    protected function handle(DocumentModel $document, UpdateDocumentData $data): DocumentModel
    {
        $announced = [$document, $data];

        DocumentUpdatingActionEvent::dispatch(...$announced);

        try {
            $document = Tables::db()->transaction(fn (): DocumentModel => $this->perform($document, $data));
        } catch (Throwable $exception) {
            DocumentUpdatingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        DocumentUpdatedActionEvent::dispatch($document);

        return $document->refresh();
    }

    private function perform(DocumentModel $document, UpdateDocumentData $data): DocumentModel
    {
        if ($data->visibility instanceof DocumentVisibility && ! $this->library->collection($document->collection)->allows($data->visibility)) {
            throw ValidationException::withMessages(['visibility' => "The collection [{$document->collection}] does not allow {$data->visibility->value} documents."]);
        }

        $changes = array_filter([
            'title' => $data->title,
            'description' => $data->description,
            'language' => $data->language,
            'public_url' => $data->publicUrl,
            'status' => $data->status,
            'visibility' => $data->visibility,
            'principals' => is_array($data->principals) ? array_values(array_unique($data->principals)) : $data->principals,
            'effective_at' => $data->effectiveAt,
            'expires_at' => $data->expiresAt,
            'meta' => $data->meta,
        ], fn (mixed $value): bool => ! $value instanceof Missing);

        $document->fill($changes);

        if (is_array($data->owners)) {
            $this->metadata->replaceOwners($document, $data->owners);
        }

        if (is_array($data->terms)) {
            $this->metadata->replaceTerms($document, $data->terms);
        }

        // Owners and terms live in their own tables: touch the document so
        // the ingest window sees the change.
        $document->updated_at = $document->freshTimestamp();
        $document->save();

        return $document;
    }
}
