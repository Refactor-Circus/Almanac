<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Database\Factories\EvalSetFactory;
use RefactorCircus\Almanac\Domains\Eval\Enums\EvalLevel;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A named set of queries with graded judgments (D-021).
 *
 * @property int $id
 * @property string $slug
 * @property string $collection
 * @property string|null $description
 * @property EvalLevel $level
 * @property string $primary_metric
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, EvalQueryModel> $queries
 * @property-read Collection<int, EvalRunModel> $runs
 */
final class EvalSetModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<EvalSetFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('eval_sets');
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
        return ['level' => EvalLevel::class];
    }

    protected static function newFactory(): EvalSetFactory
    {
        return EvalSetFactory::new();
    }

    /**
     * @return HasMany<EvalQueryModel, $this>
     */
    public function queries(): HasMany
    {
        return $this->hasMany(EvalQueryModel::class, 'eval_set_id')->orderBy('id');
    }

    /**
     * @return HasMany<EvalRunModel, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(EvalRunModel::class, 'eval_set_id');
    }
}
