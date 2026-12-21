<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Database\Factories\DocumentVersionFactory;
use RefactorCircus\Almanac\Domains\Document\Enums\VersionStatus;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * One content version of a document (D-004): the file's sha256 when the
 * package can read it, else the host's change stamp.
 *
 * @property int $id
 * @property int $document_id
 * @property string $version_key
 * @property string|null $tarmac_document_uuid
 * @property string|null $tarmac_parse_uuid
 * @property string|null $index_run_id
 * @property string|null $parser
 * @property string|null $chunker
 * @property string|null $chunker_hash
 * @property VersionStatus $status
 * @property int|null $page_count
 * @property int $chunk_count
 * @property int $chunks_written
 * @property string|null $failure
 * @property Carbon|null $parsed_at
 * @property Carbon|null $chunked_at
 * @property Carbon|null $indexed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read DocumentModel $document
 * @property-read Collection<int, DocumentChunkModel> $chunks
 */
final class DocumentVersionModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<DocumentVersionFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('document_versions');
    }

    public function getConnectionName(): ?string
    {
        return parent::getConnectionName() ?? Tables::connection();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VersionStatus::class,
            'page_count' => 'integer',
            'chunk_count' => 'integer',
            'chunks_written' => 'integer',
            'parsed_at' => 'datetime',
            'chunked_at' => 'datetime',
            'indexed_at' => 'datetime',
        ];
    }

    protected static function newFactory(): DocumentVersionFactory
    {
        return DocumentVersionFactory::new();
    }

    /**
     * @return BelongsTo<DocumentModel, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(DocumentModel::class, 'document_id')->withTrashed();
    }

    /**
     * @return HasMany<DocumentChunkModel, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(DocumentChunkModel::class, 'document_version_id')->orderBy('ordinal');
    }
}
