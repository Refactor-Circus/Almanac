<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Library\Resources\CollectionResource;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Http\Requests\Request;

final class IndexCollectionRequest extends Request
{
    public function authorize(): bool
    {
        return $this->mayRead();
    }

    public function persist(): JsonResponse
    {
        return CollectionResource::collection(array_values(app(Library::class)->collections()))->response();
    }
}
