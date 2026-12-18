<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Support;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Ingest\Actions\ReconcileDocumentAction;

/**
 * Ingest one document now: the ingest batch's own item
 * (ReconcileDocumentAction), so a single document goes the same way as the
 * scheduled sweep - written from stored chunks, re-chunked, or handed to an
 * `almanac:index-document` run - and the answer says which.
 */
final class IngestOutcome
{
    /**
     * @return array{id: string, document: string, collection: string, outcome: string, written: int, unchanged: int, removed: int}
     */
    public static function of(DocumentModel $document, bool $reparse, bool $rechunk): array
    {
        /** @var array{document: string, outcome: string, written: int, unchanged: int, removed: int} $result */
        $result = app(ReconcileDocumentAction::class)->execute(['document' => $document->uuid, 'reparse' => $reparse, 'rechunk' => $rechunk]);

        return [
            'id' => $document->uuid,
            'document' => $document->slug,
            'collection' => $document->collection,
            'outcome' => $result['outcome'],
            'written' => $result['written'],
            'unchanged' => $result['unchanged'],
            'removed' => $result['removed'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'reparse' => ['sometimes', 'boolean'],
            'rechunk' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'document' => $schema->string()->description('The document\'s slug.')->required(),
            'collection' => $schema->string()->required(),
            'outcome' => $schema->string()->enum(['written', 'rechunked', 'started', 'removed', 'skipped'])->description('written: stored chunks went to the index; rechunked: re-chunked from the stored parse and written; started: a parse run was started and finishes in the background; removed: not published, so its chunks left search; skipped: no version to ingest yet.')->required(),
            'written' => $schema->integer()->required(),
            'unchanged' => $schema->integer()->required(),
            'removed' => $schema->integer()->required(),
        ];
    }
}
