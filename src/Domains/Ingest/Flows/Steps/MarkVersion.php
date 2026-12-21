<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows\Steps;

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Support\Tables;

/**
 * Set a version's status and failure, as when a parse wait times out.
 */
final class MarkVersion
{
    /**
     * @return array{status: string}
     */
    public function execute(string $document, string $versionKey, string $status, ?string $failure = null): array
    {
        $model = DocumentModel::withTrashed()->where('uuid', $document)->first();
        $version = $model === null ? null : DocumentVersionModel::query()->where('document_id', $model->id)->where('version_key', $versionKey)->latest('id')->first();

        if ($version !== null) {
            Tables::db()->transaction(fn (): bool => $version->forceFill(['status' => VersionStatus::from($status), 'failure' => $failure])->save());
        }

        return ['status' => $status];
    }
}
