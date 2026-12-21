<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Http\Requests;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Eval\Actions\ListEvalRunsAction;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Resources\EvalRunResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class IndexEvalRunRequest extends Request
{
    private ?EvalSetModel $resolvedSet = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->set());
    }

    public function persist(): JsonResponse
    {
        /** @var Collection<int, EvalRunModel> $runs */
        $runs = app(ListEvalRunsAction::class)->execute($this->set());

        return EvalRunResource::collection($runs)->response();
    }

    private function set(): EvalSetModel
    {
        return $this->resolvedSet ??= $this->evalSetNamed($this->route('set'));
    }
}
