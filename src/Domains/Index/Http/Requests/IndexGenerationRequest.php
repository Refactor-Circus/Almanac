<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Http\Requests;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Index\Actions\ListGenerationsAction;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Resources\IndexGenerationResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class IndexGenerationRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', IndexGenerationModel::class);
    }

    public function persist(): JsonResponse
    {
        /** @var Collection<int, IndexGenerationModel> $generations */
        $generations = app(ListGenerationsAction::class)->execute();

        return IndexGenerationResource::collection($generations)->response();
    }
}
