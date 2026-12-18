<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Almanac\Domains\Index\Actions\CreateGenerationAction;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Resources\IndexGenerationResource;
use RefactorCircus\Almanac\Http\Requests\Request;

final class StoreGenerationRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', IndexGenerationModel::class);
    }

    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:2000'],
            'point' => ['sometimes', 'boolean'],
        ];
    }

    public function persist(): JsonResponse
    {
        $note = $this->validated('note');

        /** @var IndexGenerationModel $generation */
        $generation = app(CreateGenerationAction::class)->execute(is_string($note) ? $note : null, $this->boolean('point'), $this->user());

        return (new IndexGenerationResource($generation))->response()->setStatusCode(201);
    }
}
