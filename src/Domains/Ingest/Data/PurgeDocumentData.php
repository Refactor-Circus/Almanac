<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * How far an erasure reaches (AC 34): `purge_tarmac` also deletes the
 * document's Tarmac documents and their parses.
 */
final readonly class PurgeDocumentData extends Data
{
    public function __construct(
        public bool $purgeTarmac = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'purge_tarmac' => ['sometimes', 'boolean'],
        ];
    }
}
