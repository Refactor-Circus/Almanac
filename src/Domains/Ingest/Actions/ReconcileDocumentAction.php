<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Actions;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentReconciledActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentReconcilingActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentReconcilingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Services\IndexRuns;
use RefactorCircus\Almanac\Domains\Ingest\Services\VersionChunker;
use RefactorCircus\Almanac\Domains\Library\Contracts\PublicationRule;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * One cheap, bounded item of the ingest batch (AC 22). It never parses
 * inline and never waits:
 *
 * - not published, trashed or gone: its chunks leave every write target (`removed`);
 * - published with a `chunked` or `indexed` current version made with the
 *   chunker settings in force (and no re-parse or re-chunk asked): its
 *   stored chunks are written incrementally (`written`); a document with more
 *   than `ingest.large_document_chunks` chunks writes in its own run (`started`);
 * - published with a parsed version whose chunker settings changed, or
 *   `rechunk`: re-chunked from the stored Tarmac parse, then written (`rechunked`);
 * - otherwise: one `almanac:index-document` run is started (`started`).
 */
final class ReconcileDocumentAction extends Action
{
    public function __construct(
        private readonly ChunkWriter $writer,
        private readonly PublicationRule $publication,
        private readonly VersionChunker $chunker,
        private readonly IndexRuns $runs,
        private readonly Repository $config,
    ) {}

    /**
     * @param  array{document: string, reparse?: bool, rechunk?: bool}  $item  A batch item's payload.
     * @return array{document: string, outcome: string, written: int, unchanged: int, removed: int}
     */
    protected function handle(array $item): array
    {
        $uuid = $item['document'];
        $reparse = ($item['reparse'] ?? false) === true;
        $rechunk = ($item['rechunk'] ?? false) === true;

        DocumentReconcilingActionEvent::dispatch($uuid, $reparse, $rechunk);

        try {
            $document = DocumentModel::withTrashed()->with(['owners', 'terms'])->where('uuid', $uuid)->first();
            $result = $this->reconcile($uuid, $document, $reparse, $rechunk);
        } catch (Throwable $exception) {
            DocumentReconcilingFailedActionEvent::dispatch($exception, $uuid, $reparse, $rechunk);

            throw $exception;
        }

        DocumentReconciledActionEvent::dispatch($uuid, $result['outcome'], $result);

        return $result;
    }

    /**
     * @return array{document: string, outcome: string, written: int, unchanged: int, removed: int}
     */
    private function reconcile(string $uuid, ?DocumentModel $document, bool $reparse, bool $rechunk): array
    {
        if ($document === null || ! $this->publication->publishes($document)) {
            return $this->outcome($uuid, 'removed', removed: $this->writer->removeDocument($document ?? (new DocumentModel)->forceFill(['uuid' => $uuid])));
        }

        $version = $document->currentVersion();

        if ($version === null) {
            return $this->outcome($uuid, 'skipped');
        }

        if (! $reparse && ! $rechunk && $version->status->hasChunks() && ($this->chunker->isCurrent($document, $version) || $version->tarmac_parse_uuid === null)) {
            return $this->write($document, $version, 'written');
        }

        if (! $reparse && ($rechunk || $version->status->hasChunks())) {
            $parse = $this->chunker->parseOf($version);

            if ($parse !== null) {
                $this->chunker->fromParse($document, $version, $parse);

                return $this->write($document, $version->refresh(), 'rechunked');
            }
        }

        $this->runs->start($document, $version->version_key, $reparse);

        return $this->outcome($uuid, 'started');
    }

    /**
     * Write the stored chunks here, or in their own run when the document is large.
     *
     * @return array{document: string, outcome: string, written: int, unchanged: int, removed: int}
     */
    private function write(DocumentModel $document, DocumentVersionModel $version, string $outcome): array
    {
        $large = $this->config->get('almanac.ingest.large_document_chunks');

        if (is_numeric($large) && $version->chunk_count > (int) $large) {
            $this->runs->start($document, $version->version_key, purpose: 'write');

            return $this->outcome($document->uuid, $outcome === 'rechunked' ? 'rechunked' : 'started');
        }

        /** @var array{status: string, written: int, unchanged: int, removed: int} $result */
        $result = app(WriteDocumentChunksAction::class)->execute($document->uuid, $version->version_key);

        return $this->outcome($document->uuid, $outcome, $result['written'], $result['unchanged'], $result['removed']);
    }

    /**
     * @return array{document: string, outcome: string, written: int, unchanged: int, removed: int}
     */
    private function outcome(string $uuid, string $outcome, int $written = 0, int $unchanged = 0, int $removed = 0): array
    {
        return ['document' => $uuid, 'outcome' => $outcome, 'written' => $written, 'unchanged' => $unchanged, 'removed' => $removed];
    }
}
