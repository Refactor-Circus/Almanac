<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RefactorCircus\Almanac\Database\Factories\DocumentTermFactory;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A taxonomy term of a document (a type, a topic).
 *
 * @property int $id
 * @property int $document_id
 * @property string $taxonomy
 * @property string $value
 * @property-read DocumentModel $document
 */
final class DocumentTermModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<DocumentTermFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected static function newFactory(): DocumentTermFactory
    {
        return DocumentTermFactory::new();
    }

    public function getTable(): string
    {
        return Tables::name('document_terms');
    }

    public function getConnectionName(): ?string
    {
        return parent::getConnectionName() ?? Tables::connection();
    }

    /**
     * @return BelongsTo<DocumentModel, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(DocumentModel::class, 'document_id')->withTrashed();
    }
}
