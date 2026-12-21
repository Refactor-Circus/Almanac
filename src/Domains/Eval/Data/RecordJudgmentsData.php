<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Data;

use RefactorCircus\Keystone\Data\Attributes\ListOf;
use RefactorCircus\Keystone\Data\Data;

/**
 * Human grades to record on a set (AC 74).
 */
final readonly class RecordJudgmentsData extends Data
{
    /**
     * @param  list<JudgmentData>  $judgments
     */
    public function __construct(
        #[ListOf(JudgmentData::class)]
        public array $judgments,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $rules = ['judgments' => ['required', 'array', 'min:1', 'max:1000']];

        foreach (JudgmentData::rules() as $key => $rule) {
            $rules['judgments.*.'.$key] = $rule;
        }

        return $rules;
    }
}
