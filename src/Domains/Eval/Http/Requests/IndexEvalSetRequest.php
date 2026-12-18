<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Http\Requests;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Eval\Actions\ListEvalSetsAction;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Resources\EvalSetResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class IndexEvalSetRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', EvalSetModel::class);
    }

    public function persist(): JsonResponse
    {
        /** @var Collection<int, EvalSetModel> $sets */
        $sets = app(ListEvalSetsAction::class)->execute();

        return EvalSetResource::collection($sets)->response();
    }
}
