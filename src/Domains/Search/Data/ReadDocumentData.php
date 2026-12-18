<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Widen context after a retrieval (AC 54): a chunk by its key with up to 3
 * chunks before and after, a page of a document with up to 2 pages either
 * side, or a section of a document by its path. `search_id` links the read
 * to the search that led to it (AC 58).
 */
final readonly class ReadDocumentData extends Data
{
    /**
     * @param  list<string>|null  $section  The section path, outermost heading first.
     */
    public function __construct(
        public ?string $chunk = null,
        public ?string $collection = null,
        public ?string $document = null,
        public ?int $page = null,
        public ?array $section = null,
        public int $before = 0,
        public int $after = 0,
        public ?string $searchId = null,
        public ?bool $includeBoxes = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'chunk' => ['nullable', 'string', 'max:200', 'required_without:document'],
            'collection' => ['nullable', 'string', 'max:100'],
            'document' => ['nullable', 'string', 'max:255', 'required_without:chunk'],
            'page' => ['nullable', 'integer', 'min:1', 'prohibits:section'],
            'section' => ['nullable', 'array', 'min:1', 'max:20'],
            'section.*' => ['string', 'max:500'],
            'before' => ['sometimes', 'integer', 'min:0', 'max:3'],
            'after' => ['sometimes', 'integer', 'min:0', 'max:3'],
            'search_id' => ['nullable', 'string', 'max:64'],
            'include_boxes' => ['nullable', 'boolean'],
        ];
    }
}
