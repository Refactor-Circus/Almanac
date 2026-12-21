<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Search\Actions\RetrievePassagesAction;
use RefactorCircus\Almanac\Domains\Search\Data\RetrievePassagesData;
use RefactorCircus\Almanac\Domains\Search\Support\RetrievePassagesResult;
use RefactorCircus\Almanac\Http\Requests\Request;

final class RetrievePassagesRequest extends Request
{
    public function authorize(): bool
    {
        return $this->mayRead();
    }

    public function rules(): array
    {
        return RetrievePassagesData::rules();
    }

    public function persist(): JsonResponse
    {
        /** @var RetrievePassagesResult $result */
        $result = app(RetrievePassagesAction::class)->execute(RetrievePassagesData::fromValidated($this->validated()), $this->reader());

        return new JsonResponse($result->toArray());
    }
}
