<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Actions;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentChunksWritingActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentChunksWritingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentChunksWrittenActionEvent;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Impex\Domains\Flow\Concerns\CanResume;
use RefactorCircus\Impex\Domains\Flow\Contracts\Resumable;
use RefactorCircus\Impex\Domains\Run\Data\Resume;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Write a version's stored chunks to every write target, `bulk_size` per
 * request (AC 23.7, 27). As an Impex step it is resumable (D-007): once
 * fewer than `ingest.resume_margin_seconds` remain before the step's
 * ceiling it checkpoints `{next ordinal}:{version_key}` and yields. A
 * resumed step whose version key no longer matches starts again.
 *
 * Once every chunk is written the version is `indexed` and the document's
 * previously indexed version `superseded`. A version that is no longer the
 * document's current one is left alone (`superseded`).
 */
final class WriteDocumentChunksAction extends Action implements Resumable
{
    use CanResume;

    public function __construct(
        private readonly ChunkWriter $writer,
        private readonly Repository $config,
    ) {}

    /**
     * @return array{status: string, written: int, unchanged: int, removed: int}|Resume
     */
    protected function handle(string $document, string $versionKey): array|Resume
    {
        $from = $this->resumeFrom($versionKey);

        DocumentChunksWritingActionEvent::dispatch($document, $versionKey, $from);

        try {
            $model = DocumentModel::withTrashed()->where('uuid', $document)->first();
            $version = $model?->currentVersion();

            if ($model === null || $version === null || $version->version_key !== $versionKey || ! $version->status->hasChunks()) {
                return ['status' => 'superseded', 'written' => 0, 'unchanged' => 0, 'removed' => 0];
            }

            $result = $this->writer->write($model, $version, $from, fn (): bool => $this->outOfTime());

            if ($result->next !== null) {
                Tables::db()->transaction(fn (): bool => $version->forceFill(['chunks_written' => $result->next])->save());

                return $this->yieldTo($result->next.':'.$versionKey);
            }

            Tables::db()->transaction(function () use ($model, $version): void {
                DocumentVersionModel::query()
                    ->where('document_id', $model->id)
                    ->whereKeyNot($version->id)
                    ->whereIn('status', [VersionStatus::Indexed->value, VersionStatus::Chunked->value])
                    ->update(['status' => VersionStatus::Superseded->value, 'updated_at' => Carbon::now()]);

                $version->forceFill([
                    'status' => VersionStatus::Indexed,
                    'chunks_written' => $version->chunk_count,
                    'indexed_at' => Carbon::now(),
                ])->save();
            });
        } catch (Throwable $exception) {
            DocumentChunksWritingFailedActionEvent::dispatch($exception, $document, $versionKey, $from);

            throw $exception;
        }

        DocumentChunksWrittenActionEvent::dispatch($document, $versionKey, $result->toArray());

        return ['status' => 'indexed', ...$result->toArray()];
    }

    /**
     * The ordinal a resumed step starts from: the checkpoint's, when it was
     * taken for this version key, else 0.
     */
    private function resumeFrom(string $versionKey): int
    {
        $cursor = $this->cursor();

        if ($cursor === null || ! str_contains($cursor, ':')) {
            return 0;
        }

        [$next, $key] = explode(':', $cursor, 2);

        return $key === $versionKey && ctype_digit($next) ? (int) $next : 0;
    }

    /**
     * Whether the step should checkpoint now: Impex's own deadline, or
     * fewer than `ingest.resume_margin_seconds` left on it.
     */
    private function outOfTime(): bool
    {
        if ($this->shouldYield()) {
            return true;
        }

        $margin = $this->config->get('almanac.ingest.resume_margin_seconds');
        $remaining = $this->secondsRemaining();

        return $remaining > 0 && is_numeric($margin) && $remaining <= (int) $margin;
    }
}
