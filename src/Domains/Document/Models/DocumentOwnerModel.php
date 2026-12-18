<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RefactorCircus\Almanac\Database\Factories\DocumentOwnerFactory;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A typed reference from a document to one of the host's records (D-005),
 * with its label denormalised so indexing never lazy-loads.
 *
 * @property int $id
 * @property int $document_id
 * @property string $owner_type
 * @property string $owner_key
 * @property string $label
 * @property int $position
 * @property-read DocumentModel $document
 */
final class DocumentOwnerModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<DocumentOwnerFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    protected static function newFactory(): DocumentOwnerFactory
    {
        return DocumentOwnerFactory::new();
    }

    public function getTable(): string
    {
        return Tables::name('document_owners');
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
        return ['position' => 'integer'];
    }

    /**
     * @return BelongsTo<DocumentModel, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(DocumentModel::class, 'document_id')->withTrashed();
    }
}
