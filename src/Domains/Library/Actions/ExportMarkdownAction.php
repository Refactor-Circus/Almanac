<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Actions;

use Illuminate\Support\Facades\Storage;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Library\Contracts\PublicationRule;
use RefactorCircus\Almanac\Domains\Library\Data\ExportMarkdownData;
use RefactorCircus\Almanac\Domains\Library\Events\MarkdownExportedActionEvent;
use RefactorCircus\Almanac\Domains\Library\Events\MarkdownExportingActionEvent;
use RefactorCircus\Almanac\Domains\Library\Events\MarkdownExportingFailedActionEvent;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Export a collection's published documents as Markdown files (AC 68):
 * `{prefix}/{slug}.md` with front matter (title, file_url, owners, terms,
 * version), the current version's chunks in order with their overlap
 * removed, and a `<!-- page N -->` marker at each page change. Files whose
 * document is no longer published are removed. Writes files, not rows.
 */
final class ExportMarkdownAction extends Action
{
    public function __construct(private readonly PublicationRule $publication) {}

    /**
     * @return array{written: int, removed: int}
     */
    protected function handle(ExportMarkdownData $data): array
    {
        MarkdownExportingActionEvent::dispatch($data);

        try {
            $disk = Storage::disk($data->disk);
            $prefix = trim($data->prefix, '/');
            $published = [];
            $written = 0;

            $documents = DocumentModel::query()->published()->inCollection($data->collection)->with(['owners', 'terms'])->orderBy('id')->get();

            foreach ($documents as $document) {
                if (! $this->publication->publishes($document)) {
                    continue;
                }

                $path = ltrim($prefix.'/'.$document->slug.'.md', '/');
                $published[$path] = true;

                if ($data->since !== null && $document->updated_at->lt($data->since) && $disk->exists($path)) {
                    continue;
                }

                $version = $document->currentVersion();

                if ($version === null || ! $version->status->hasChunks()) {
                    continue;
                }

                $disk->put($path, $this->markdown($document, array_values($version->chunks()->get()->all()), $version->version_key));
                $written++;
            }

            $removed = 0;

            foreach ($disk->allFiles($prefix) as $file) {
                if (str_ends_with($file, '.md') && ! isset($published[$file])) {
                    $disk->delete($file);
                    $removed++;
                }
            }
        } catch (Throwable $exception) {
            MarkdownExportingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        MarkdownExportedActionEvent::dispatch($data, $written, $removed);

        return ['written' => $written, 'removed' => $removed];
    }

    /**
     * @param  list<DocumentChunkModel>  $chunks
     */
    private function markdown(DocumentModel $document, array $chunks, string $version): string
    {
        $lines = ['---', 'title: '.self::quote($document->title)];

        if ($document->fileUrl() !== null) {
            $lines[] = 'file_url: '.self::quote((string) $document->fileUrl());
        }

        foreach (['owners' => $document->ownerLabels(), 'terms' => $document->termValues()] as $key => $values) {
            if ($values !== []) {
                $lines[] = $key.':';

                foreach ($values as $type => $list) {
                    $lines[] = '  '.$type.': ['.implode(', ', array_map(fn (?string $value): string => self::quote((string) $value), $list)).']';
                }
            }
        }

        $lines[] = 'version: '.self::quote($version);
        $lines[] = '---';
        $body = '';
        $page = null;
        $previous = null;

        foreach ($chunks as $chunk) {
            if ($chunk->page_start !== $page) {
                $page = $chunk->page_start;
                $body .= "\n<!-- page {$page} -->\n";
            }

            $content = $previous !== null && $previous->section_path === $chunk->section_path
                ? self::withoutOverlap($previous->content, $chunk->content)
                : $chunk->content;

            $body .= "\n".trim($content)."\n";
            $previous = $chunk;
        }

        return implode("\n", $lines)."\n".$body;
    }

    /**
     * The next chunk without the longest prefix it repeats from the end of
     * the previous one (the packer's overlap).
     */
    private static function withoutOverlap(string $previous, string $next): string
    {
        $limit = min(mb_strlen($previous), mb_strlen($next), 4000);

        for ($length = $limit; $length >= 20; $length--) {
            if (mb_substr($previous, -$length) === mb_substr($next, 0, $length)) {
                return ltrim(mb_substr($next, $length));
            }
        }

        return $next;
    }

    private static function quote(string $value): string
    {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }
}
