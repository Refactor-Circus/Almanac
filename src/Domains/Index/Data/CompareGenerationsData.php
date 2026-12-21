<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Keystone\Data\Data;

/**
 * Two indexes (or aliases) to compare on a sample of documents (AC 42).
 */
final readonly class CompareGenerationsData extends Data
{
    public function __construct(
        public string $from,
        public string $to,
        public ?string $collection = null,
        public int $sample = 50,
        public ?int $seed = null,
        public string $keyField = 'document',
        public bool $coverageOnly = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'from' => ['required', 'string', 'max:255'],
            'to' => ['required', 'string', 'max:255', 'different:from'],
            'collection' => ['nullable', 'string', Rule::in(array_keys((array) config('almanac.collections', [])))],
            'sample' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'seed' => ['nullable', 'integer'],
            'key_field' => ['sometimes', 'string', Rule::in(['document', 'slug'])],
            'coverage_only' => ['sometimes', 'boolean'],
        ];
    }
}
