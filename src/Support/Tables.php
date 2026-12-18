<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Support;

use RefactorCircus\Keystone\Database\Tables as KeystoneTables;

/**
 * The table each of Almanac's records lives in, from the `almanac.tables`
 * config key. Models and the migrations ask here, so renaming a table is one
 * config change made before the migrations run.
 */
final class Tables extends KeystoneTables
{
    protected const string CONFIG = 'almanac.tables';

    /**
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        'documents' => 'almanac_documents',
        'document_owners' => 'almanac_document_owners',
        'document_terms' => 'almanac_document_terms',
        'document_versions' => 'almanac_document_versions',
        'document_chunks' => 'almanac_document_chunks',
        'index_generations' => 'almanac_index_generations',
        'eval_sets' => 'almanac_eval_sets',
        'eval_queries' => 'almanac_eval_queries',
        'eval_judgments' => 'almanac_eval_judgments',
        'eval_runs' => 'almanac_eval_runs',
    ];
}
