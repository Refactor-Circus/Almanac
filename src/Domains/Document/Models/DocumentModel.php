<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Database\Factories\DocumentFactory;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Document\Enums\SourceType;
use RefactorCircus\Almanac\Support\Concerns\HasPublicUuid;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A document of a collection: its source, metadata, owners, terms, access
 * and content versions. The slug is its stable public id within the
 * collection (D-012).
 *
 * @property int $id
 * @property string $uuid
 * @property string $collection
 * @property string $slug
 * @property string $title
 * @property string|null $description
 * @property string $language
 * @property SourceType $source_type
 * @property string|null $source_url
 * @property string|null $source_disk
 * @property string|null $source_path
 * @property string|null $tarmac_document_uuid
 * @property string|null $public_url
 * @property string|null $mime_type
 * @property DocumentStatus $status
 * @property DocumentVisibility $visibility
 * @property list<string> $principals
 * @property string|null $version_key
 * @property Carbon|null $effective_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $source_updated_at
 * @property string|null $external_source
 * @property string|null $external_id
 * @property array<string, mixed> $meta
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, DocumentOwnerModel> $owners
 * @property-read Collection<int, DocumentTermModel> $terms
 * @property-read Collection<int, DocumentVersionModel> $versions
 */
final class DocumentModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    use HasPublicUuid;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $attributes = [
        'principals' => '[]',
        'meta' => '{}',
    ];

    public function getTable(): string
    {
        return Tables::name('documents');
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
            'source_type' => SourceType::class,
            'status' => DocumentStatus::class,
            'visibility' => DocumentVisibility::class,
            'principals' => 'array',
            'meta' => 'array',
            'effective_at' => 'datetime',
            'expires_at' => 'datetime',
            'source_updated_at' => 'datetime',
        ];
    }

    protected static function newFactory(): DocumentFactory
    {
        return DocumentFactory::new();
    }

    /**
     * @return HasMany<DocumentOwnerModel, $this>
     */
    public function owners(): HasMany
    {
        return $this->hasMany(DocumentOwnerModel::class, 'document_id')->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<DocumentTermModel, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(DocumentTermModel::class, 'document_id')->orderBy('id');
    }

    /**
     * @return HasMany<DocumentVersionModel, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersionModel::class, 'document_id')->orderBy('id');
    }

    /**
     * The newest version whose key matches the document's current key.
     */
    public function currentVersion(): ?DocumentVersionModel
    {
        if ($this->version_key === null) {
            return null;
        }

        return DocumentVersionModel::query()
            ->where('document_id', $this->id)
            ->where('version_key', $this->version_key)
            ->latest('id')
            ->first();
    }

    /**
     * What citations link to: the public URL, else the source URL.
     */
    public function fileUrl(): ?string
    {
        return $this->public_url ?? ($this->source_type === SourceType::Url ? $this->source_url : null);
    }

    /**
     * Owner labels by owner type.
     *
     * @return array<string, list<string>>
     */
    public function ownerLabels(): array
    {
        $labels = [];

        foreach ($this->owners as $owner) {
            $labels[$owner->owner_type][] = $owner->label;
        }

        return $labels;
    }

    /**
     * Term values by taxonomy.
     *
     * @return array<string, list<string>>
     */
    public function termValues(): array
    {
        $values = [];

        foreach ($this->terms as $term) {
            $values[$term->taxonomy][] = $term->value;
        }

        return $values;
    }

    /**
     * Published, not trashed, in effect and not expired. Reads columns only.
     *
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query, ?CarbonInterface $at = null): void
    {
        $at ??= Carbon::now();

        $query->where('status', DocumentStatus::Published->value)
            ->whereNull($this->qualifyColumn('deleted_at'))
            ->where(fn (Builder $query): Builder => $query->whereNull('effective_at')->orWhere('effective_at', '<=', $at))
            ->where(fn (Builder $query): Builder => $query->whereNull('expires_at')->orWhere('expires_at', '>=', $at->copy()->startOfDay()));
    }

    /**
     * Documents whose expiry fell inside the window: an expiry touches no
     * column, so the ingest window finds them here.
     *
     * @param  Builder<self>  $query
     */
    public function scopeExpiredBetween(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereNotNull('expires_at')->whereBetween('expires_at', [$from, $to]);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeChangedSince(Builder $query, CarbonInterface $since): void
    {
        $query->where(fn (Builder $query): Builder => $query->where('updated_at', '>=', $since)->orWhere('deleted_at', '>=', $since));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeInCollection(Builder $query, string $collection): void
    {
        $query->where('collection', $collection);
    }
}
