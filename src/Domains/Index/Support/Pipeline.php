<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Support;

use RefactorCircus\Almanac\Domains\Index\Exceptions\InferenceNotReadyException;
use RefactorCircus\Almanac\Domains\Ingest\Support\ChunkerSettings;
use RefactorCircus\Almanac\Domains\Library\Services\Library;

/**
 * Everything that decides what a generation holds: the mapping and
 * analyzers, the inference endpoints and every collection's chunker.
 * Its hash is a generation's `pipeline_hash` (AC 37, 44).
 */
final readonly class Pipeline
{
    /**
     * @param  array<string, mixed>  $index  The create-index body.
     * @param  array<string, string>  $inference  Role => endpoint id.
     * @param  array<string, string>  $chunkers  Collection => chunker hash.
     */
    public function __construct(
        public array $index,
        public array $inference,
        public array $chunkers,
    ) {}

    public static function fromConfig(): self
    {
        $library = app(Library::class);
        $chunkers = [];

        foreach ($library->collections() as $key => $collection) {
            $chunkers[$key] = ChunkerSettings::fromConfig($collection->chunker)->hash();
        }

        ksort($chunkers);

        return new self(IndexMapping::for($library), self::inference(), $chunkers);
    }

    /**
     * The inference endpoints the pipeline uses, by role.
     *
     * @return array<string, string>
     */
    public static function inference(): array
    {
        $semantic = (array) config('almanac.index.inference.semantic', []);
        $id = $semantic['id'] ?? null;

        if (! is_string($id) || trim($id) === '') {
            throw InferenceNotReadyException::unnamed();
        }

        $endpoints = ['semantic' => $id];

        if (is_string($semantic['search_id'] ?? null) && $semantic['search_id'] !== '') {
            $endpoints['semantic_search'] = $semantic['search_id'];
        }

        $rerank = (array) config('almanac.search.rerank', []);

        if (($rerank['enabled'] ?? false) === true && is_string($rerank['inference_id'] ?? null) && $rerank['inference_id'] !== '') {
            $endpoints['rerank'] = $rerank['inference_id'];
        }

        return $endpoints;
    }

    /**
     * The endpoints written documents are embedded with (warmed before writes).
     *
     * @return list<string>
     */
    public function writeEndpoints(): array
    {
        return [$this->inference['semantic']];
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(): array
    {
        return ['index' => $this->index, 'inference' => $this->inference, 'chunkers' => $this->chunkers];
    }

    public function hash(): string
    {
        // Reranking is search-time only and never changes what is indexed.
        $inference = $this->inference;
        unset($inference['rerank']);

        return hash('sha256', (string) json_encode(self::canonical(['index' => $this->index, 'inference' => $inference, 'chunkers' => $this->chunkers])));
    }

    /**
     * Sort maps by key at every depth, leaving lists in order.
     */
    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::canonical(...), $value);
    }
}
