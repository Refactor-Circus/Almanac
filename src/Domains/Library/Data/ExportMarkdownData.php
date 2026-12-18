<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Data;

use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;
use RefactorCircus\Keystone\Data\Data;

/**
 * Where to export a collection as Markdown (AC 68).
 */
final readonly class ExportMarkdownData extends Data
{
    public function __construct(
        public string $collection,
        public string $disk,
        public string $prefix = '',
        public ?CarbonInterface $since = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'collection' => ['required', 'string', Rule::in(array_keys((array) config('almanac.collections', [])))],
            'disk' => ['required', 'string', 'max:255'],
            'prefix' => ['sometimes', 'string', 'max:1024'],
            'since' => ['nullable', 'date'],
        ];
    }
}
