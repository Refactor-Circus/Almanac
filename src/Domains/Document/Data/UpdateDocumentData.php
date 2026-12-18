<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Data;

use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Keystone\Data\Attributes\ListOf;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * A partial update of a document's metadata. Metadata never creates a
 * content version (D-004); only what was sent changes.
 */
final readonly class UpdateDocumentData extends Data
{
    /**
     * @param  list<string>|Missing  $principals
     * @param  array<string, mixed>|Missing  $meta
     * @param  list<OwnerData>|Missing  $owners
     * @param  array<string, list<string>>|Missing  $terms
     */
    public function __construct(
        public string|Missing $title = new Missing,
        public string|Missing|null $description = new Missing,
        public string|Missing $language = new Missing,
        public string|Missing|null $publicUrl = new Missing,
        public DocumentStatus|Missing $status = new Missing,
        public DocumentVisibility|Missing $visibility = new Missing,
        public array|Missing $principals = new Missing,
        public CarbonInterface|Missing|null $effectiveAt = new Missing,
        public CarbonInterface|Missing|null $expiresAt = new Missing,
        public array|Missing $meta = new Missing,
        #[ListOf(OwnerData::class)]
        public array|Missing $owners = new Missing,
        public array|Missing $terms = new Missing,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        $owners = [];

        foreach (OwnerData::rules() as $key => $rule) {
            $owners['owners.*.'.$key] = $rule;
        }

        return [
            'title' => ['sometimes', 'string', 'max:500'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'language' => ['sometimes', 'string', 'max:16'],
            'public_url' => ['sometimes', 'nullable', 'url', 'max:4096'],
            'status' => ['sometimes', Rule::enum(DocumentStatus::class)],
            'visibility' => ['sometimes', Rule::enum(DocumentVisibility::class)],
            'principals' => ['sometimes', 'array', 'max:200'],
            'principals.*' => ['string', 'max:255'],
            'effective_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
            'meta' => ['sometimes', 'array'],
            'owners' => ['sometimes', 'array', 'max:200'],
            ...$owners,
            'terms' => ['sometimes', 'array'],
            'terms.*' => ['array', 'max:200'],
            'terms.*.*' => ['string', 'max:255'],
        ];
    }
}
