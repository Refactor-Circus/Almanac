<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Eval\Actions\ImportEvalSetAction;
use RefactorCircus\Almanac\Domains\Eval\Data\ImportEvalSetData;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Resources\EvalSetResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class ImportEvalSetRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', EvalSetModel::class);
    }

    public function rules(): array
    {
        return ImportEvalSetData::rules();
    }

    /**
     * 201 for a new set; 200 when an existing set's queries were replaced.
     */
    public function persist(): JsonResponse
    {
        /** @var EvalSetModel $set */
        $set = app(ImportEvalSetAction::class)->execute(ImportEvalSetData::fromValidated($this->validated()));
        $created = $set->wasRecentlyCreated;

        return (new EvalSetResource($set->loadCount('queries')))->response()->setStatusCode($created ? 201 : 200);
    }
}
