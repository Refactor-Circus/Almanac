<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Flows\Steps;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;
use RefactorCircus\Almanac\Domains\Document\Actions\DeleteDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Ingest\Actions\ImportDocumentPagesAction;
use RefactorCircus\Almanac\Domains\Ingest\Data\ImportDocumentPagesData;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;
use RefactorCircus\Almanac\Domains\Library\Support\FrontMatter;

/**
 * One directory collection's pass (AC 66, 67): every `.md`/`.markdown` file
 * under `disk`/`prefix` is one published document (`slug` = the path under
 * the prefix without extension), registered with its front matter, chunked
 * with the Markdown chunker and written. Only files modified in the window
 * are read (modification times come from the listing); documents whose
 * file is gone are deleted, except when the listing is empty.
 */
final class IndexDirectory
{
    public function __construct(
        private readonly Library $library,
        private readonly RegisterDocumentAction $register,
        private readonly ImportDocumentPagesAction $import,
        private readonly DeleteDocumentAction $delete,
        private readonly ChunkWriter $writer,
    ) {}

    /**
     * @return array{files: int, written: int, removed: int}
     */
    public function execute(string $collection, ?string $since = null): array
    {
        $collection = $this->library->collection($collection);
        $disk = Storage::disk((string) $collection->disk);
        $files = $this->files($disk, $collection->prefix);

        if ($files === []) {
            Log::warning("Almanac: the directory collection [{$collection->key}] lists no Markdown files under [{$collection->disk}:{$collection->prefix}]; nothing was removed.");

            return ['files' => 0, 'written' => 0, 'removed' => 0];
        }

        $since = $since === null ? null : Carbon::parse($since);
        $known = DocumentModel::query()->inCollection($collection->key)->pluck('slug')->all();
        $written = 0;

        foreach ($files as $slug => $file) {
            if ($since !== null && in_array($slug, $known, true) && $file['modified'] !== null && $file['modified'] < $since->getTimestamp()) {
                continue;
            }

            $this->write($collection, $disk, $slug, $file['path']);
            $written++;
        }

        $removed = 0;

        foreach (DocumentModel::query()->inCollection($collection->key)->whereNotIn('slug', array_keys($files))->get() as $gone) {
            $this->delete->execute($gone);
            $removed++;
        }

        return ['files' => count($files), 'written' => $written, 'removed' => $removed];
    }

    private function write(Collection $collection, Filesystem $disk, string $slug, string $path): void
    {
        $contents = (string) $disk->get($path);
        $matter = FrontMatter::parse($contents);
        $fields = $matter->fields;
        $version = 'sha256:'.hash('sha256', $contents);

        $document = $this->register->execute(RegisterDocumentData::from(array_filter([
            'collection' => $collection->key,
            'slug' => $slug,
            'title' => is_string($fields['title'] ?? null) && $fields['title'] !== '' ? $fields['title'] : self::title($slug, $matter->body),
            'source_type' => 'disk',
            'source_disk' => $collection->disk,
            'source_path' => $path,
            'mime_type' => 'text/markdown',
            'status' => 'published',
            'language' => is_string($fields['language'] ?? null) ? $fields['language'] : null,
            'visibility' => is_string($fields['visibility'] ?? null) ? $fields['visibility'] : null,
            'principals' => is_array($fields['principals'] ?? null) ? array_values($fields['principals']) : null,
            'owners' => is_array($fields['owners'] ?? null) ? self::owners($fields['owners']) : null,
            'terms' => is_array($fields['terms'] ?? null) ? array_map(fn (mixed $values): array => array_values((array) $values), $fields['terms']) : null,
            'version' => $version,
        ], fn (mixed $value): bool => $value !== null)));

        $current = $document->currentVersion();

        if ($current === null || ! $current->status->hasChunks()) {
            $current = $this->import->execute($document, new ImportDocumentPagesData($version, [1 => $matter->body], 'markdown'));
        }

        $this->writer->write($document->refresh(), $current);
    }

    /**
     * Markdown files by slug, with their modification time from the listing.
     *
     * @return array<string, array{path: string, modified: int|null}>
     */
    private function files(Filesystem $disk, string $prefix): array
    {
        $files = [];
        $listing = $disk instanceof FilesystemAdapter
            ? $disk->getDriver()->listContents($prefix, true)
            : array_map(fn (string $path): FileAttributes => new FileAttributes($path), $disk->allFiles($prefix));

        foreach ($listing as $item) {
            if (! $item instanceof FileAttributes || preg_match('/\.(md|markdown)$/i', $item->path()) !== 1) {
                continue;
            }

            $relative = ltrim($prefix === '' ? $item->path() : substr($item->path(), strlen($prefix)), '/');
            $files[(string) preg_replace('/\.(md|markdown)$/i', '', $relative)] = ['path' => $item->path(), 'modified' => $item->lastModified()];
        }

        ksort($files);

        return $files;
    }

    /**
     * @param  array<array-key, mixed>  $owners  Type => keys.
     * @return list<array{type: string, key: string}>
     */
    private static function owners(array $owners): array
    {
        $list = [];

        foreach ($owners as $type => $keys) {
            foreach ((array) $keys as $key) {
                $list[] = ['type' => (string) $type, 'key' => is_scalar($key) ? (string) $key : ''];
            }
        }

        return $list;
    }

    private static function title(string $slug, string $body): string
    {
        if (preg_match('/^#\s+(.+)$/m', $body, $heading) === 1) {
            return trim($heading[1]);
        }

        return ucfirst(str_replace(['-', '_', '/'], ' ', basename($slug)));
    }
}
