<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Pagination\Pagination;

/**
 * Which registered documents to list, a page at a time: by collection,
 * status, visibility, and a title or slug fragment.
 */
final readonly class ListDocumentsData extends Data
{
    public function __construct(
        public ?string $collection = null,
        public ?DocumentStatus $status = null,
        public ?DocumentVisibility $visibility = null,
        public ?string $query = null,
        public int $perPage = 25,
        public int $page = 1,
    ) {}

    /**
     * How the list pages; its tool states the same limits.
     */
    public static function pagination(): Pagination
    {
        return Pagination::pages(default: 25, max: 100);
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'collection' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(DocumentStatus::class)],
            'visibility' => ['nullable', Rule::enum(DocumentVisibility::class)],
            'query' => ['nullable', 'string', 'max:255'],
            ...self::pagination()->rules(),
        ];
    }
}
