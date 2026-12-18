<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Library\Resources\CollectionResource;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class ListCollectionsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->mayRead();
    }

    protected function handle(array $validated): ResponseFactory
    {
        return CollectionResource::collection(array_values(app(Library::class)->collections()))->toStructuredResponse();
    }
}
