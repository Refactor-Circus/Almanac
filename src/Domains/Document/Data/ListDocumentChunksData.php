<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Data;

use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Pagination\Pagination;

/**
 * Which stored chunks of a document to list: those of a version (the
 * current one by default), in reading order, a page at a time.
 */
final readonly class ListDocumentChunksData extends Data
{
    public function __construct(
        public ?string $version = null,
        public int $perPage = 50,
        public int $page = 1,
    ) {}

    public static function pagination(): Pagination
    {
        return Pagination::pages(default: 50, max: 200);
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'version' => ['nullable', 'string', 'max:255'],
            ...self::pagination()->rules(),
        ];
    }
}
