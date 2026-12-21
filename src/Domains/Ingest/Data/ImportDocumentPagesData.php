<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Data;

use Closure;
use RefactorCircus\Keystone\Data\Data;

/**
 * Pages parsed somewhere else (AC 18): the content version they are, the
 * pages as 1-based page number => Markdown, and the parser to record.
 */
final readonly class ImportDocumentPagesData extends Data
{
    /**
     * @param  array<int, string>  $pages
     */
    public function __construct(
        public string $versionKey,
        public array $pages,
        public string $parser = 'imported',
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'version_key' => ['required', 'string', 'max:255'],
            'pages' => ['required', 'array', 'min:1', 'max:10000', function (string $attribute, mixed $value, Closure $fail): void {
                foreach (array_keys(is_array($value) ? $value : []) as $page) {
                    if ((! is_int($page) && ! ctype_digit((string) $page)) || (int) $page < 1) {
                        $fail('The pages must be keyed by 1-based page numbers.');

                        return;
                    }
                }
            }],
            'pages.*' => ['string'],
            'parser' => ['sometimes', 'string', 'max:64'],
        ];
    }
}
