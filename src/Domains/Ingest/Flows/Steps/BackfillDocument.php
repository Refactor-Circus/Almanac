<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows\Steps;

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Ingest\Services\VersionChunker;

/**
 * One item of a backfill (AC 41): write the document's stored chunks into
 * the one building generation, never calling Tarmac. With `rechunk` the
 * version is first re-chunked from its stored parse. A document without a
 * chunked current version is reported `unchunked`, for `almanac:ingest`.
 */
final class BackfillDocument
{
    public function __construct(
        private readonly ChunkWriter $writer,
        private readonly VersionChunker $chunker,
    ) {}

    /**
     * @param  array{document: string, generation: string, rechunk?: bool}  $item
     * @return array{outcome: string, slug: string, written: int, unchanged: int, removed: int}
     */
    public function execute(array $item): array
    {
        $document = DocumentModel::query()->with(['owners', 'terms'])->where('uuid', $item['document'])->firstOrFail();
        $version = $document->currentVersion();
        $outcome = 'written';

        if ($version !== null && ($item['rechunk'] ?? false) === true && ($parse = $this->chunker->parseOf($version)) !== null) {
            $this->chunker->fromParse($document, $version, $parse);
            $version->refresh();
            $outcome = 'rechunked';
        }

        if ($version === null || ! $version->status->hasChunks()) {
            return ['outcome' => 'unchunked', 'slug' => $document->slug, 'written' => 0, 'unchanged' => 0, 'removed' => 0];
        }

        $result = $this->writer->write($document, $version, targets: IndexGenerationModel::query()->where('uuid', $item['generation'])->get());

        return ['outcome' => $outcome, 'slug' => $document->slug, ...$result->toArray()];
    }
}
