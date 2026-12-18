<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Eval\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Almanac\Domains\Eval\Enums\EvalLevel;
use RefactorCircus\Keystone\Data\Data;

/**
 * An eval set to import (AC 69): `jsonl` (one query per line with its
 * judgments) or `trec` (a topics TSV in `contents` and a qrels file in
 * `qrels`). The set is created when new.
 */
final readonly class ImportEvalSetData extends Data
{
    public function __construct(
        public string $set,
        public string $format,
        public string $contents,
        public ?string $qrels = null,
        public ?string $collection = null,
        public EvalLevel $level = EvalLevel::Document,
        public string $primaryMetric = 'ndcg@10',
        public ?string $description = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'set' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9][a-z0-9._-]*$/'],
            'format' => ['required', Rule::in(['jsonl', 'trec'])],
            'contents' => ['required', 'string'],
            'qrels' => ['nullable', 'required_if:format,trec', 'string'],
            'collection' => ['nullable', 'string', Rule::in(array_keys((array) config('almanac.collections', [])))],
            'level' => ['sometimes', Rule::enum(EvalLevel::class)],
            'primary_metric' => ['sometimes', 'string', 'regex:/^(ndcg|recall|mrr|hit)@\d+$/'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
