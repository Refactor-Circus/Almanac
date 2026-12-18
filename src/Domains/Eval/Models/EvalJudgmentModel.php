<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Almanac\Database\Factories\EvalJudgmentFactory;
use RefactorCircus\Almanac\Domains\Eval\Enums\JudgmentSource;
use RefactorCircus\Almanac\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A graded judgment (0-3) of one target (a document slug or chunk key) for a query.
 *
 * @property int $id
 * @property int $eval_query_id
 * @property string $target
 * @property int $grade
 * @property JudgmentSource $source
 * @property string|null $judged_by_type
 * @property int|string|null $judged_by_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read EvalQueryModel $evalQuery
 */
final class EvalJudgmentModel extends Model
{
    use DispatchesModelEvents;

    /** @use HasFactory<EvalJudgmentFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return Tables::name('eval_judgments');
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
        return ['grade' => 'integer', 'source' => JudgmentSource::class];
    }

    protected static function newFactory(): EvalJudgmentFactory
    {
        return EvalJudgmentFactory::new();
    }

    /**
     * @return BelongsTo<EvalQueryModel, $this>
     */
    public function evalQuery(): BelongsTo
    {
        return $this->belongsTo(EvalQueryModel::class, 'eval_query_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function judgedBy(): MorphTo
    {
        return $this->morphTo('judged_by');
    }
}
