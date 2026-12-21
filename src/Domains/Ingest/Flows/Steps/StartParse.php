<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows\Steps;

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel as TarmacDocumentModel;
use RefactorCircus\Tarmac\Facades\Tarmac;

/**
 * Ask Tarmac to parse the version's document with the collection's parser
 * (AC 23.3) and record the parse. Tried once: a retry would pay the parser
 * for the same pages again. `settled` says the parse finished before this
 * step did (as it does when Tarmac runs its flows inline), so the flow does
 * not wait for a signal that already went by.
 */
final class StartParse
{
    public function __construct(private readonly Library $library) {}

    /**
     * @return array{parse: string, settled: bool}
     */
    public function execute(string $document, string $versionKey, string $tarmacDocument): array
    {
        $model = DocumentModel::withTrashed()->where('uuid', $document)->firstOrFail();
        $version = DocumentVersionModel::query()->where('document_id', $model->id)->where('version_key', $versionKey)->latest('id')->firstOrFail();
        $parser = $this->library->find($model->collection)->parser ?? config('almanac.ingest.parser');

        Tables::db()->transaction(fn (): bool => $version->forceFill(['status' => VersionStatus::Parsing, 'failure' => null])->save());

        $parse = Tarmac::parse(TarmacDocumentModel::query()->where('uuid', $tarmacDocument)->firstOrFail(), is_string($parser) && $parser !== '' ? $parser : null);

        Tables::db()->transaction(fn (): bool => $version->forceFill(['tarmac_parse_uuid' => $parse->uuid, 'parser' => $parse->parser])->save());

        return ['parse' => $parse->uuid, 'settled' => $parse->refresh()->status->settled()];
    }
}
