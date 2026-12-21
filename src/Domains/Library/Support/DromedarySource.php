<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Support;

use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Library\Exceptions\DromedarySourceRefusedException;
use RefactorCircus\Almanac\Domains\Library\Services\Library;

/**
 * A Dromedary source config for the alias (AC 86, B-04): one row per chunk,
 * the embeddings, principals and block boxes hidden. Dromedary bypasses the
 * access scope, so it is refused unless every collection is public-only or
 * the host vouches that the read key is restricted.
 */
final class DromedarySource
{
    /**
     * Fields Dromedary never describes or returns.
     *
     * @var list<string>
     */
    public const array HIDDEN = ['passage_semantic', 'passage_semantic.*', 'principals', 'blocks'];

    public function __construct(private readonly Library $library) {}

    /**
     * @return array{driver: string, connection: string, label: string, only: list<string>, hidden_columns: list<string>, share_rows: bool, notes: string}
     */
    public function config(string $label = 'Documents', bool $assumeRestrictedKey = false): array
    {
        $exposed = array_keys(array_filter($this->library->collections(), fn (Collection $collection): bool => ! $collection->publicOnly()));

        if ($exposed !== [] && ! $assumeRestrictedKey) {
            throw DromedarySourceRefusedException::forCollections(array_map(strval(...), $exposed));
        }

        $connection = config('almanac.index.connection');

        return [
            'driver' => 'elasticsearch',
            'connection' => is_string($connection) && $connection !== '' ? $connection : 'default',
            'label' => $label,
            'only' => [ChunkWriter::alias()],
            'hidden_columns' => self::HIDDEN,
            'share_rows' => true,
            'notes' => 'One row is one chunk (a passage) of a document; `document` and `slug` identify the document and `page_start` is 1-based. Count and group documents here. For meaning-based search, use retrieve-passages-tool instead.',
        ];
    }
}
