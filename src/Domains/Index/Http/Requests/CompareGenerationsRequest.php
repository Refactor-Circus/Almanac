<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Index\Actions\CompareGenerationsAction;
use RefactorCircus\Almanac\Domains\Index\Data\CompareGenerationsData;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Http\Requests\Request;

final class CompareGenerationsRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', IndexGenerationModel::class);
    }

    public function rules(): array
    {
        return CompareGenerationsData::rules();
    }

    public function persist(): JsonResponse
    {
        /** @var array<string, mixed> $comparison */
        $comparison = app(CompareGenerationsAction::class)->execute(CompareGenerationsData::fromValidated($this->validated()));

        return new JsonResponse($comparison);
    }
}
