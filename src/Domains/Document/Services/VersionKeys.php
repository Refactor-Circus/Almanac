<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Services;

use Illuminate\Support\Facades\Storage;
use RefactorCircus\Almanac\Domains\Document\Enums\SourceType;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel as TarmacDocumentModel;

/**
 * A document's content version key (D-004): the sha256 of its file when
 * Almanac can read it (a disk file, a Tarmac document), else the host's
 * change stamp (`source_updated_at`), else the key it already has. Metadata
 * edits never change it.
 */
final class VersionKeys
{
    public function for(DocumentModel $document, ?string $explicit = null): string
    {
        if ($explicit !== null && $explicit !== '') {
            return $explicit;
        }

        $hash = match ($document->source_type) {
            SourceType::Disk => $this->diskHash($document),
            SourceType::Tarmac => $this->tarmacHash($document),
            default => null,
        };

        if ($hash !== null) {
            return 'sha256:'.$hash;
        }

        if ($document->source_updated_at !== null) {
            return 'stamp:'.$document->source_updated_at->toIso8601ZuluString();
        }

        return $document->version_key ?? 'stamp:'.$document->freshTimestamp()->toIso8601ZuluString();
    }

    private function diskHash(DocumentModel $document): ?string
    {
        if ($document->source_disk === null || $document->source_path === null) {
            return null;
        }

        $disk = Storage::disk($document->source_disk);

        if (! $disk->exists($document->source_path)) {
            return null;
        }

        $stream = $disk->readStream($document->source_path);

        if (! is_resource($stream)) {
            return null;
        }

        try {
            $context = hash_init('sha256');
            hash_update_stream($context, $stream);

            return hash_final($context);
        } finally {
            fclose($stream);
        }
    }

    private function tarmacHash(DocumentModel $document): ?string
    {
        if ($document->tarmac_document_uuid === null) {
            return null;
        }

        $sha = TarmacDocumentModel::query()->where('uuid', $document->tarmac_document_uuid)->value('sha256');

        return is_string($sha) && $sha !== '' ? $sha : null;
    }
}
