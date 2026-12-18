<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Eval\Actions\RecordJudgmentsAction;
use RefactorCircus\Almanac\Domains\Eval\Data\RecordJudgmentsData;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Http\Requests\Request;

final class RecordJudgmentsRequest extends Request
{
    private ?EvalSetModel $resolvedSet = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('judge', $this->set());
    }

    public function rules(): array
    {
        return RecordJudgmentsData::rules();
    }

    public function persist(): JsonResponse
    {
        /** @var int $recorded */
        $recorded = app(RecordJudgmentsAction::class)->execute($this->set(), RecordJudgmentsData::fromValidated($this->validated()), $this->user());

        return new JsonResponse(['set' => $this->set()->slug, 'recorded' => $recorded]);
    }

    private function set(): EvalSetModel
    {
        return $this->resolvedSet ??= $this->evalSetNamed($this->route('set'));
    }
}
