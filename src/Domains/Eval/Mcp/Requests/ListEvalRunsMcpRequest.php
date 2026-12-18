<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Mcp\Requests;

use Illuminate\Database\Eloquent\Collection;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Almanac\Domains\Eval\Actions\ListEvalRunsAction;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Resources\EvalRunResource;
use RefactorCircus\Almanac\Mcp\Requests\Request;

final class ListEvalRunsMcpRequest extends Request
{
    protected function rules(): array
    {
        return ['set' => ['required', 'string', 'max:255']];
    }

    protected function handle(array $validated): Response|ResponseFactory
    {
        $set = $this->evalSetNamed($validated['set']);

        if (! $this->allows('view', $set)) {
            return Response::error('Unauthorized.');
        }

        /** @var Collection<int, EvalRunModel> $runs */
        $runs = app(ListEvalRunsAction::class)->execute($set);

        return EvalRunResource::collection($runs)->additional(['set' => $set->slug, 'primary_metric' => $set->primary_metric])->toStructuredResponse();
    }
}
