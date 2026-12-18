<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Database\Factories\EvalRunFactory;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Support\Concerns\HasPublicUuid;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * One replay of an eval set against an index, or a run imported from another system, with its metrics.
 *
 * @property int $id
 * @property string $uuid
 * @property int $eval_set_id
 * @property string $target
 * @property int|null $generation_id
 * @property array<string, mixed> $settings
 * @property array<string, mixed> $metrics
 * @property array<string, array<string, mixed>> $queries
 * @property string|null $ran_by_type
 * @property int|string|null $ran_by_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read EvalSetModel $set
 * @property-read IndexGenerationModel|null $generation
 */
final class EvalRunModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<EvalRunFactory> */
    use HasFactory;

    use HasPublicUuid;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('eval_runs');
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
        return ['settings' => 'array', 'metrics' => 'array', 'queries' => 'array'];
    }

    protected static function newFactory(): EvalRunFactory
    {
        return EvalRunFactory::new();
    }

    /**
     * @return BelongsTo<EvalSetModel, $this>
     */
    public function set(): BelongsTo
    {
        return $this->belongsTo(EvalSetModel::class, 'eval_set_id');
    }

    /**
     * @return BelongsTo<IndexGenerationModel, $this>
     */
    public function generation(): BelongsTo
    {
        return $this->belongsTo(IndexGenerationModel::class, 'generation_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function ranBy(): MorphTo
    {
        return $this->morphTo('ran_by');
    }

    /**
     * The run's value of a metric overall, or null when it has none.
     */
    public function metric(string $name): ?float
    {
        $overall = $this->metrics['overall'] ?? [];
        $value = is_array($overall) ? ($overall[$name] ?? null) : null;

        return is_numeric($value) ? (float) $value : null;
    }
}
