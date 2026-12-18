<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * One owner reference of a document: its configured type and the key the
 * type's resolver reads. The label is resolved when omitted.
 */
final readonly class OwnerData extends Data
{
    public function __construct(
        public string $type,
        public string $key,
        public ?string $label = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:255'],
            'key' => ['required', 'string', 'max:255'],
            'label' => ['nullable', 'string', 'max:255'],
        ];
    }
}
