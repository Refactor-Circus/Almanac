<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Index\Actions\PointAliasAction;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Resources\IndexGenerationResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class PointGenerationRequest extends Request
{
    private ?IndexGenerationModel $resolvedGeneration = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->generation());
    }

    /**
     * `force` skips the eval gate (and is recorded); `baseline` names the run
     * or index the gate compares against.
     */
    public function rules(): array
    {
        return [
            'force' => ['sometimes', 'boolean'],
            'baseline' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function persist(): JsonResponse
    {
        $baseline = $this->validated('baseline');

        /** @var IndexGenerationModel $generation */
        $generation = app(PointAliasAction::class)->execute($this->generation(), $this->boolean('force'), is_string($baseline) ? $baseline : null, $this->user());

        return (new IndexGenerationResource($generation))->response();
    }

    private function generation(): IndexGenerationModel
    {
        return $this->resolvedGeneration ??= $this->generationNamed($this->route('generation'));
    }
}
