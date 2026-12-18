<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Database\Factories\EvalQueryFactory;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * One query of an eval set, with its filters and boosts.
 *
 * @property int $id
 * @property int $eval_set_id
 * @property string $key
 * @property string|null $kind
 * @property string $query
 * @property array<string, list<string>> $filters
 * @property array<string, list<string>> $boosts
 * @property string|null $notes
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read EvalSetModel $set
 * @property-read Collection<int, EvalJudgmentModel> $judgments
 */
final class EvalQueryModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<EvalQueryFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('eval_queries');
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
        return ['filters' => 'array', 'boosts' => 'array'];
    }

    protected static function newFactory(): EvalQueryFactory
    {
        return EvalQueryFactory::new();
    }

    /**
     * @return BelongsTo<EvalSetModel, $this>
     */
    public function set(): BelongsTo
    {
        return $this->belongsTo(EvalSetModel::class, 'eval_set_id');
    }

    /**
     * @return HasMany<EvalJudgmentModel, $this>
     */
    public function judgments(): HasMany
    {
        return $this->hasMany(EvalJudgmentModel::class, 'eval_query_id');
    }
}
