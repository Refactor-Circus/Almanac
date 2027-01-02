<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Actions;

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Data\CompareGenerationsData;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationsComparedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationsComparingActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationsComparingFailedActionEvent;
use RefactorCircus\Almanac\Domains\Library\Contracts\PublicationRule;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Compare two indexes on a seeded sample of documents (AC 42). Each sampled
 * document is `match`, `content-differs`, `chunk-count-differs`, `missing`
 * (published, absent from `to`), `missing-unpublished` (absent, and not
 * expected) or `extra` (in `to` only). Content is compared by a fingerprint
 * of the passages, so a foreign index can be compared by its key field.
 */
final class CompareGenerationsAction extends Action
{
    private const int MAX_HITS = 10000;

    public function __construct(
        private readonly SearchClient $client,
        private readonly PublicationRule $publication,
    ) {}

    /**
     * @return array{summary: array<string, int>, documents: list<array{key: string, slug: string, status: string, from: int, to: int}>, truncated: bool}
     */
    protected function handle(CompareGenerationsData $data): array
    {
        GenerationsComparingActionEvent::dispatch($data);

        try {
            $documents = $this->sample($data);
            $keys = array_map(fn (DocumentModel $document): string => $data->keyField === 'slug' ? $document->slug : $document->uuid, $documents);
            [$from, $fromTruncated] = $this->fingerprints($data->from, $data->keyField, $keys);
            [$to, $toTruncated] = $this->fingerprints($data->to, $data->keyField, $keys);
            $rows = [];
            $summary = [];

            foreach ($documents as $i => $document) {
                $key = $keys[$i];
                $status = $this->status($from[$key] ?? null, $to[$key] ?? null, $document, $data->coverageOnly);

                if ($status === null) {
                    continue;
                }

                $summary[$status] = ($summary[$status] ?? 0) + 1;
                $rows[] = ['key' => $key, 'slug' => $document->slug, 'status' => $status, 'from' => $from[$key]['count'] ?? 0, 'to' => $to[$key]['count'] ?? 0];
            }

            ksort($summary);
        } catch (Throwable $exception) {
            GenerationsComparingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        GenerationsComparedActionEvent::dispatch($data, $summary);

        return ['summary' => $summary, 'documents' => $rows, 'truncated' => $fromTruncated || $toTruncated];
    }

    /**
     * @param  array{count: int, fingerprint: string}|null  $from
     * @param  array{count: int, fingerprint: string}|null  $to
     */
    private function status(?array $from, ?array $to, DocumentModel $document, bool $coverageOnly): ?string
    {
        if ($from === null && $to === null) {
            return null;
        }

        if ($to === null) {
            $document->loadMissing(['owners', 'terms']);

            return $this->publication->publishes($document) ? 'missing' : 'missing-unpublished';
        }

        if ($from === null) {
            return 'extra';
        }

        if ($coverageOnly) {
            return null;
        }

        if ($from['count'] !== $to['count']) {
            return 'chunk-count-differs';
        }

        return $from['fingerprint'] === $to['fingerprint'] ? 'match' : 'content-differs';
    }

    /**
     * @return list<DocumentModel>
     */
    private function sample(CompareGenerationsData $data): array
    {
        $query = DocumentModel::withTrashed()->orderBy('id');

        if ($data->collection !== null) {
            $query->where('collection', $data->collection);
        }

        // A seeded order: the same seed always draws the same sample.
        $seed = (string) ($data->seed ?? random_int(1, PHP_INT_MAX));
        $ids = $query->pluck('id')
            ->sortBy(fn (mixed $id): string => hash('xxh3', $seed.':'.(is_scalar($id) ? (string) $id : '')))
            ->take($data->sample)
            ->all();

        return array_values(DocumentModel::withTrashed()->whereIn('id', $ids)->orderBy('id')->get()->all());
    }

    /**
     * Per key: how many index documents and a fingerprint of their passages.
     *
     * @param  list<string>  $keys
     * @return array{0: array<string, array{count: int, fingerprint: string}>, 1: bool}
     */
    private function fingerprints(string $index, string $field, array $keys): array
    {
        if ($keys === []) {
            return [[], false];
        }

        $response = $this->client->search($index, [
            'size' => self::MAX_HITS,
            'track_total_hits' => true,
            '_source' => [$field, 'passage'],
            'query' => ['terms' => [$field => $keys]],
        ]);

        $hits = is_array($response['hits']['hits'] ?? null) ? $response['hits']['hits'] : [];
        $total = $response['hits']['total']['value'] ?? count($hits);
        $passages = [];

        foreach ($hits as $hit) {
            $source = is_array($hit['_source'] ?? null) ? $hit['_source'] : [];
            $key = $source[$field] ?? null;

            if (is_string($key)) {
                $passages[$key][] = is_string($source['passage'] ?? null) ? $source['passage'] : '';
            }
        }

        $fingerprints = [];

        foreach ($passages as $key => $list) {
            sort($list);
            $fingerprints[(string) $key] = ['count' => count($list), 'fingerprint' => hash('sha256', implode("\0", $list))];
        }

        return [$fingerprints, is_int($total) && $total > count($hits)];
    }
}
