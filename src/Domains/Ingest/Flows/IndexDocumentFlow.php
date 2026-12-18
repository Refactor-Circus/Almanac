<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows;

use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Domains\Ingest\Actions\WriteDocumentChunksAction;
use RefactorCircus\Almanac\Domains\Ingest\Concerns\WarmsInference;
use RefactorCircus\Almanac\Domains\Ingest\Flows\Steps\ChunkVersion;
use RefactorCircus\Almanac\Domains\Ingest\Flows\Steps\EnsureTarmacDocument;
use RefactorCircus\Almanac\Domains\Ingest\Flows\Steps\MarkVersion;
use RefactorCircus\Almanac\Domains\Ingest\Flows\Steps\PrepareIndexRun;
use RefactorCircus\Almanac\Domains\Ingest\Flows\Steps\StartParse;
use RefactorCircus\Impex\Domains\Flow\Support\Flow;

/**
 * `almanac:index-document`: one content version, from file to index
 * (AC 23). Stand down when stale or unpublished; give Tarmac the file
 * (adopt a disk path or fetch a URL safely); parse with the collection's
 * parser; wait on the `parsed` signal (held if it came early) up to
 * `ingest.parse_wait`; chunk and store; warm inference; write resumably;
 * mark `indexed`.
 *
 * A failure retrying cannot fix (a refused fetch, a failed parse) marks
 * the version `unparseable`, leaves the indexed chunks in place and ends
 * the run without failing it.
 */
final class IndexDocumentFlow extends Flow
{
    use WarmsInference;

    public const string SLUG = 'almanac:index-document';

    /**
     * @return array{status: string, chunks_written: int, chunks_unchanged: int, chunks_removed: int, failure?: string|null}
     */
    public function handle(string $document, string $versionKey, bool $reparse = false): array
    {
        /** @var array{wait: int, tries: int} $settings */
        $settings = $this->sideEffect('settings', fn (): array => [
            'wait' => self::setting('parse_wait', 86400),
            'tries' => max(1, self::setting('tries', 2)),
        ]);

        /** @var array{state: string} $prepared */
        $prepared = $this->action(PrepareIndexRun::class, $document, $versionKey, (string) $this->context()->run->getKey(), $reparse)->run();

        if (in_array($prepared['state'], ['superseded', 'removed'], true)) {
            return self::result($prepared['state']);
        }

        if ($prepared['state'] === 'parse') {
            /** @var array{tarmac: string|null, failure: string|null} $tarmac */
            $tarmac = $this->action(EnsureTarmacDocument::class, $document, $versionKey)->tries($settings['tries'])->run();

            if ($tarmac['tarmac'] === null) {
                return self::result(VersionStatus::Unparseable->value, failure: $tarmac['failure']);
            }

            /** @var array{parse: string, settled: bool} $parse */
            $parse = $this->action(StartParse::class, $document, $versionKey, $tarmac['tarmac'])->tries(1)->run();

            if (! $parse['settled']) {
                /** @var array{status?: string} $signal */
                $signal = (array) $this->signal('parsed')->timeoutAfter($settings['wait'])->default(['status' => 'timeout'])->wait();

                if (($signal['status'] ?? null) === 'timeout') {
                    $failure = "Tarmac did not settle the parse within {$settings['wait']} seconds.";
                    $this->action(MarkVersion::class, $document, $versionKey, VersionStatus::Failed->value, $failure)->run();

                    return self::result(VersionStatus::Failed->value, failure: $failure);
                }
            }
        }

        if ($prepared['state'] !== 'write') {
            /** @var array{status: string, chunks: int, failure: string|null} $chunked */
            $chunked = $this->action(ChunkVersion::class, $document, $versionKey)->run();

            if ($chunked['status'] !== VersionStatus::Chunked->value) {
                return self::result($chunked['status'], failure: $chunked['failure']);
            }
        }

        $this->warmInference();

        /** @var array{status: string, written: int, unchanged: int, removed: int} $written */
        $written = $this->action(WriteDocumentChunksAction::class, $document, $versionKey)->tries($settings['tries'])->run();

        return self::result($written['status'], $written['written'], $written['unchanged'], $written['removed']);
    }

    /**
     * @return array{status: string, chunks_written: int, chunks_unchanged: int, chunks_removed: int, failure?: string|null}
     */
    private static function result(string $status, int $written = 0, int $unchanged = 0, int $removed = 0, ?string $failure = null): array
    {
        $result = ['status' => $status, 'chunks_written' => $written, 'chunks_unchanged' => $unchanged, 'chunks_removed' => $removed];

        return $failure === null ? $result : [...$result, 'failure' => $failure];
    }

    private static function setting(string $key, int $default): int
    {
        $value = config('almanac.ingest.'.$key);

        return is_numeric($value) && (int) $value >= 0 ? (int) $value : $default;
    }
}
