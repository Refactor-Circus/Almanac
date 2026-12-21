<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Eval\Actions\RunEvalAction;
use RefactorCircus\Almanac\Domains\Eval\Data\RunEvalData;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Resources\EvalRunResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class RunEvalRequest extends Request
{
    private ?EvalSetModel $resolvedSet = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('run', $this->set());
    }

    public function rules(): array
    {
        return RunEvalData::rules();
    }

    public function persist(): JsonResponse
    {
        /** @var EvalRunModel $run */
        $run = app(RunEvalAction::class)->execute($this->set(), RunEvalData::fromValidated($this->validated()), $this->user());

        return (new EvalRunResource($run))->response()->setStatusCode(201);
    }

    private function set(): EvalSetModel
    {
        return $this->resolvedSet ??= $this->evalSetNamed($this->route('set'));
    }
}
