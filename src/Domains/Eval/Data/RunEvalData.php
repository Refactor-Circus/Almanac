<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Almanac\Domains\Search\Enums\RetrievalMode;
use RefactorCircus\Keystone\Data\Data;

/**
 * How to replay an eval set (AC 71): against an index or alias (the alias
 * by default), with mode and rerank overrides for ablations, optionally
 * only some queries, and scoped as a guest unless `unscoped`.
 */
final readonly class RunEvalData extends Data
{
    /**
     * @param  list<string>  $only
     */
    public function __construct(
        public ?string $index = null,
        public ?RetrievalMode $mode = null,
        public ?bool $rerank = null,
        public array $only = [],
        public bool $unscoped = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'index' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', Rule::enum(RetrievalMode::class)],
            'rerank' => ['nullable', 'boolean'],
            'only' => ['sometimes', 'array'],
            'only.*' => ['string', 'max:255'],
            'unscoped' => ['sometimes', 'boolean'],
        ];
    }
}
