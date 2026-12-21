<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RefactorCircus\Almanac\Database\Factories\DocumentChunkFactory;
use RefactorCircus\Almanac\Domains\Document\Enums\ChunkKind;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A chunk of a version: the unit that is embedded, indexed and cited
 * (D-015, D-016). Its key `{document uuid}:{content hash prefix}` is a
 * passage's stable public id.
 *
 * @property int $id
 * @property int $document_version_id
 * @property int $ordinal
 * @property string $key
 * @property string $content
 * @property string $context
 * @property string $content_hash
 * @property int $token_count
 * @property int $page_start
 * @property int $page_end
 * @property list<string> $section_path
 * @property ChunkKind $kind
 * @property list<array{ref: string, page: int, box: array{left: float, top: float, width: float, height: float}|null}> $blocks
 * @property string $language
 * @property-read DocumentVersionModel $version
 */
final class DocumentChunkModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<DocumentChunkFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected static function newFactory(): DocumentChunkFactory
    {
        return DocumentChunkFactory::new();
    }

    public function getTable(): string
    {
        return Tables::name('document_chunks');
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
            'ordinal' => 'integer',
            'token_count' => 'integer',
            'page_start' => 'integer',
            'page_end' => 'integer',
            'section_path' => 'array',
            'blocks' => 'array',
            'kind' => ChunkKind::class,
        ];
    }

    /**
     * @return BelongsTo<DocumentVersionModel, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(DocumentVersionModel::class, 'document_version_id');
    }
}
