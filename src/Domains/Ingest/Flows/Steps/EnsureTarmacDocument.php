<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows\Steps;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Document\Enums\SourceType;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Ingest\Exceptions\FetchRefusedException;
use RefactorCircus\Almanac\Domains\Ingest\Exceptions\UnparseableDocumentException;
use RefactorCircus\Almanac\Domains\Ingest\Support\SafeFetcher;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel as TarmacDocumentModel;
use RefactorCircus\Tarmac\Facades\Tarmac;

/**
 * Give the version a Tarmac document to parse (AC 23.2): adopt a disk
 * source by path (AC 90), fetch a URL source through the SafeFetcher
 * (AC 32) and store its bytes, or use the Tarmac document the host named.
 * What retrying cannot fix (a refused fetch, an inline source, a file
 * Tarmac will not take) marks the version `unparseable` with the reason.
 */
final class EnsureTarmacDocument
{
    public function __construct(
        private readonly SafeFetcher $fetcher,
        private readonly Library $library,
    ) {}

    /**
     * @return array{tarmac: string|null, failure: string|null}
     */
    public function execute(string $document, string $versionKey): array
    {
        $model = DocumentModel::withTrashed()->where('uuid', $document)->firstOrFail();
        $version = DocumentVersionModel::query()->where('document_id', $model->id)->where('version_key', $versionKey)->latest('id')->firstOrFail();

        if ($version->tarmac_document_uuid !== null && TarmacDocumentModel::query()->where('uuid', $version->tarmac_document_uuid)->exists()) {
            return ['tarmac' => $version->tarmac_document_uuid, 'failure' => null];
        }

        try {
            $tarmac = $this->tarmacDocument($model);
        } catch (FetchRefusedException|UnparseableDocumentException|ValidationException $exception) {
            $failure = $exception->getMessage();

            Tables::db()->transaction(fn (): bool => $version->forceFill(['status' => VersionStatus::Unparseable, 'failure' => $failure])->save());

            return ['tarmac' => null, 'failure' => $failure];
        }

        Tables::db()->transaction(fn (): bool => $version->forceFill(['tarmac_document_uuid' => $tarmac])->save());

        return ['tarmac' => $tarmac, 'failure' => null];
    }

    private function tarmacDocument(DocumentModel $document): string
    {
        return match ($document->source_type) {
            SourceType::Disk => $document->source_disk !== null && $document->source_path !== null
                ? Tarmac::adopt($document->source_disk, $document->source_path, basename($document->source_path), $document->mime_type)->uuid
                : throw UnparseableDocumentException::noFile($document->slug, $document->source_type->value),
            SourceType::Url => $this->fetch($document),
            SourceType::Tarmac => $document->tarmac_document_uuid !== null && TarmacDocumentModel::query()->where('uuid', $document->tarmac_document_uuid)->exists()
                ? $document->tarmac_document_uuid
                : throw UnparseableDocumentException::noFile($document->slug, $document->source_type->value),
            SourceType::Inline => throw UnparseableDocumentException::noFile($document->slug, $document->source_type->value),
        };
    }

    private function fetch(DocumentModel $document): string
    {
        if ($document->source_url === null) {
            throw UnparseableDocumentException::noFile($document->slug, $document->source_type->value);
        }

        $file = $this->fetcher->fetch($document->source_url, $this->library->collection($document->collection));

        return Tarmac::store($file->name, $file->contents)->uuid;
    }
}
