<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Database\Factories\IndexGenerationFactory;
use RefactorCircus\Almanac\Domains\Index\Enums\GenerationStatus;
use RefactorCircus\Almanac\Support\Concerns\HasPublicUuid;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * One concrete Elasticsearch index behind the alias (D-006): built, made
 * live by an alias swap, then retired.
 *
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $alias
 * @property string $connection
 * @property array<string, mixed> $pipeline
 * @property string $pipeline_hash
 * @property GenerationStatus $status
 * @property string|null $created_by_type
 * @property int|string|null $created_by_id
 * @property Carbon|null $pointed_at
 * @property Carbon|null $retired_at
 * @property string|null $notes
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class IndexGenerationModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<IndexGenerationFactory> */
    use HasFactory;

    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('index_generations');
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
            'pipeline' => 'array',
            'status' => GenerationStatus::class,
            'pointed_at' => 'datetime',
            'retired_at' => 'datetime',
        ];
    }

    protected static function newFactory(): IndexGenerationFactory
    {
        return IndexGenerationFactory::new();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function createdBy(): MorphTo
    {
        return $this->morphTo('created_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForAlias(Builder $query, string $alias): Builder
    {
        return $query->where('alias', $alias);
    }

    /**
     * The live and building generations: every write target (D-006).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWriteTargets(Builder $query): Builder
    {
        return $query->whereIn('status', [GenerationStatus::Live->value, GenerationStatus::Building->value]);
    }

    public static function live(string $alias): ?self
    {
        return self::query()->forAlias($alias)->where('status', GenerationStatus::Live->value)->first();
    }
}
