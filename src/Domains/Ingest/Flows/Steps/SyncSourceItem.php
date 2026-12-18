<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Flows\Steps;

use Illuminate\Database\Eloquent\Builder;
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Actions\WithdrawDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;

/**
 * One item of `almanac:sync` (AC 19): register a document through
 * RegisterDocumentAction, validated by its rules, or withdraw the documents
 * of an external id the source says is gone.
 */
final class SyncSourceItem
{
    public function __construct(
        private readonly RegisterDocumentAction $register,
        private readonly WithdrawDocumentAction $withdraw,
    ) {}

    /**
     * @param  array{kind: string, document?: array<string, mixed>, external_source?: string|null, external_id?: string}  $item
     * @return array{outcome: string, documents: int}
     */
    public function execute(array $item): array
    {
        if ($item['kind'] === 'withdraw') {
            $source = $item['external_source'] ?? null;
            $documents = DocumentModel::query()
                ->where('external_id', $item['external_id'] ?? '')
                ->when($source !== null, fn (Builder $query) => $query->where('external_source', $source))
                ->where('status', '!=', DocumentStatus::Withdrawn->value)
                ->get();

            foreach ($documents as $document) {
                $this->withdraw->execute($document);
            }

            return ['outcome' => 'withdrawn', 'documents' => $documents->count()];
        }

        $this->register->execute(RegisterDocumentData::from($item['document'] ?? []));

        return ['outcome' => 'registered', 'documents' => 1];
    }
}
