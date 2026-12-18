<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * One human grade: a query of the set, a target (document slug or chunk
 * key) and a grade from 0 (not relevant) to 3 (perfect).
 */
final readonly class JudgmentData extends Data
{
    public function __construct(
        public string $query,
        public string $target,
        public int $grade,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'query' => ['required', 'string', 'max:255'],
            'target' => ['required', 'string', 'max:255'],
            'grade' => ['required', 'integer', 'between:0,3'],
        ];
    }
}
