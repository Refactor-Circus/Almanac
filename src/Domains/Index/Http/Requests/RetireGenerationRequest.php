<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Index\Actions\RetireGenerationAction;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Resources\IndexGenerationResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class RetireGenerationRequest extends Request
{
    private ?IndexGenerationModel $resolvedGeneration = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('delete', $this->generation());
    }

    /**
     * `delete` also drops the concrete index.
     */
    public function rules(): array
    {
        return ['delete' => ['sometimes', 'boolean']];
    }

    public function persist(): JsonResponse
    {
        /** @var IndexGenerationModel $generation */
        $generation = app(RetireGenerationAction::class)->execute($this->generation(), $this->boolean('delete'));

        return (new IndexGenerationResource($generation))->response();
    }

    private function generation(): IndexGenerationModel
    {
        return $this->resolvedGeneration ??= $this->generationNamed($this->route('generation'));
    }
}
