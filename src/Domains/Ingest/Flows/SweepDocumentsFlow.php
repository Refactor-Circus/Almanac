<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows;

use RefactorCircus\Impex\Domains\Flow\Support\Flow;

/**
 * `almanac:sweep` (AC 28): an `initial` ingest as a child run, because an
 * Impex schedule passes no arguments. It carries owner and term changes
 * that did not touch a document's `updated_at`.
 */
final class SweepDocumentsFlow extends Flow
{
    public const string SLUG = 'almanac:sweep';

    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        return (array) $this->child(IngestDocumentsFlow::SLUG, null, null, true)->run();
    }
}
