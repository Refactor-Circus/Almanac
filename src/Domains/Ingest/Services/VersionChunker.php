<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Services;

use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\Chunker;
use RefactorCircus\Almanac\Domains\Ingest\Contracts\Redactor;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkData;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkerSettings;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkSource;
use RefactorCircus\Almanac\Domains\Ingest\Support\SourceBlock;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Tarmac\Domains\Parse\Enums\ParseStatus;
use RefactorCircus\Tarmac\Domains\Parse\Models\BlockModel;
use RefactorCircus\Tarmac\Domains\Parse\Models\ParseModel;

/**
 * Chunks a content version, from its Tarmac parse (StructuredChunker) or
 * from pages of Markdown (MarkdownChunker), redacts when the collection
 * asks (AC 35), keys each chunk `{document uuid}:{hash prefix}` and stores
 * them in one transaction, marking the version `chunked`.
 */
final class VersionChunker
{
    public const string STRUCTURED = 'structured';

    public const string MARKDOWN = 'markdown';

    public function __construct(
        private readonly Chunker $chunker,
        private readonly MarkdownChunker $markdown,
        private readonly Redactor $redactor,
        private readonly Library $library,
    ) {}

    /**
     * The settings in force for a document's collection and a chunker.
     */
    public function settings(DocumentModel $document, string $chunker = self::STRUCTURED): ChunkerSettings
    {
        return ChunkerSettings::fromConfig($this->library->find($document->collection)->chunker ?? [])->withChunker($chunker);
    }

    /**
     * Whether a version's chunks were made with the settings now in force.
     */
    public function isCurrent(DocumentModel $document, DocumentVersionModel $version): bool
    {
        return $version->chunker_hash !== null
            && $version->chunker_hash === $this->settings($document, $version->chunker ?? self::STRUCTURED)->hash();
    }

    /**
     * The version's completed Tarmac parse, read-only, if it has one.
     */
    public function parseOf(DocumentVersionModel $version): ?ParseModel
    {
        if ($version->tarmac_parse_uuid === null) {
            return null;
        }

        return ParseModel::query()
            ->where('uuid', $version->tarmac_parse_uuid)
            ->where('status', ParseStatus::Completed->value)
            ->first();
    }

    /**
     * Chunk the parse's blocks; returns the chunk count.
     */
    public function fromParse(DocumentModel $document, DocumentVersionModel $version, ParseModel $parse): int
    {
        $settings = $this->settings($document);
        $blocks = array_values($parse->blocks()->orderBy('position')->get()->map(fn (BlockModel $block): SourceBlock => new SourceBlock(
            $block->reference,
            $block->page,
            $block->type->value,
            $block->text,
            $block->box()?->toArray(),
            $block->level,
        ))->all());

        return $this->store($document, $version, $this->chunker->chunk(new ChunkSource($document->title, $settings, $blocks)), $settings, [
            'parser' => $parse->parser,
            'page_count' => $parse->page_count,
            'tarmac_parse_uuid' => $parse->uuid,
            'parsed_at' => $parse->finished_at ?? Carbon::now(),
        ]);
    }

    /**
     * Chunk pages of Markdown (1-based page => Markdown); returns the chunk count.
     *
     * @param  array<int, string>  $pages
     */
    public function fromPages(DocumentModel $document, DocumentVersionModel $version, array $pages, string $parser): int
    {
        $settings = $this->settings($document, self::MARKDOWN);

        return $this->store($document, $version, $this->markdown->chunk(new ChunkSource($document->title, $settings, pages: $pages)), $settings, [
            'parser' => $parser,
            'page_count' => $pages === [] ? 0 : max(array_keys($pages)),
            'parsed_at' => Carbon::now(),
        ]);
    }

    /**
     * Replace the version's chunks and mark it `chunked`.
     *
     * @param  list<ChunkData>  $chunks
     * @param  array<string, mixed>  $attributes  More version columns to set.
     */
    public function store(DocumentModel $document, DocumentVersionModel $version, array $chunks, ChunkerSettings $settings, array $attributes = []): int
    {
        $redact = $this->library->find($document->collection)->redact ?? false;
        $hash = $settings->hash();
        $rows = [];
        $seen = [];

        foreach ($chunks as $ordinal => $chunk) {
            if ($redact) {
                $chunk = $chunk->withText($this->redactor->redact($chunk->content), $this->redactor->redact($chunk->context));
            }

            $contentHash = hash('sha256', $chunk->context.$chunk->content.$hash);

            // Identical text twice in one version (repeated boilerplate) still needs two keys.
            for ($repeat = 1; isset($seen[substr($contentHash, 0, 16)]); $repeat++) {
                $contentHash = hash('sha256', $chunk->context.$chunk->content.$hash.'#'.$repeat);
            }

            $seen[substr($contentHash, 0, 16)] = true;

            $rows[] = [
                'document_version_id' => $version->id,
                'ordinal' => $ordinal,
                'key' => $document->uuid.':'.substr($contentHash, 0, 16),
                'content' => $chunk->content,
                'context' => $chunk->context,
                'content_hash' => $contentHash,
                'token_count' => $chunk->tokenCount,
                'page_start' => $chunk->pageStart,
                'page_end' => $chunk->pageEnd,
                'section_path' => (string) json_encode($chunk->sectionPath, JSON_UNESCAPED_UNICODE),
                'kind' => $chunk->kind->value,
                'blocks' => (string) json_encode($chunk->blocks, JSON_UNESCAPED_UNICODE),
                'language' => $document->language,
            ];
        }

        Tables::db()->transaction(function () use ($version, $rows, $settings, $attributes): void {
            DocumentChunkModel::query()->where('document_version_id', $version->id)->delete();

            foreach (array_chunk($rows, 200) as $batch) {
                DocumentChunkModel::query()->insert($batch);
            }

            $version->forceFill([
                ...$attributes,
                'status' => VersionStatus::Chunked,
                'chunker' => $settings->chunker,
                'chunker_hash' => $settings->hash(),
                'chunk_count' => count($rows),
                'chunks_written' => 0,
                'failure' => null,
                'chunked_at' => Carbon::now(),
            ])->save();
        });

        return count($rows);
    }
}
