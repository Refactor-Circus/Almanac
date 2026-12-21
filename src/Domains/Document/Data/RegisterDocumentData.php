<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Data;

use Carbon\CarbonInterface;
use Illuminate\Validation\Rule;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentStatus;
use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Document\Enums\SourceType;
use RefactorCircus\Keystone\Data\Attributes\ListOf;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * A document to create or update: found by (`external_source`,
 * `external_id`) when both are given, else by (`collection`, `slug`).
 * Owners and terms are replaced when sent and kept when left out.
 */
final readonly class RegisterDocumentData extends Data
{
    /**
     * @param  list<string>  $principals
     * @param  array<string, mixed>  $meta
     * @param  list<OwnerData>|Missing  $owners
     * @param  array<string, list<string>>|Missing  $terms
     */
    public function __construct(
        public string $collection,
        public string $slug,
        public string $title,
        public SourceType $sourceType,
        public ?string $description = null,
        public ?string $language = null,
        public ?string $sourceUrl = null,
        public ?string $sourceDisk = null,
        public ?string $sourcePath = null,
        public ?string $tarmacDocument = null,
        public ?string $publicUrl = null,
        public ?string $mimeType = null,
        public DocumentStatus $status = DocumentStatus::Published,
        public ?DocumentVisibility $visibility = null,
        public array $principals = [],
        public ?CarbonInterface $effectiveAt = null,
        public ?CarbonInterface $expiresAt = null,
        public ?CarbonInterface $sourceUpdatedAt = null,
        public ?string $externalSource = null,
        public ?string $externalId = null,
        public ?string $version = null,
        public array $meta = [],
        #[ListOf(OwnerData::class)]
        public array|Missing $owners = new Missing,
        public array|Missing $terms = new Missing,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'collection' => ['required', 'string', Rule::in(array_keys((array) config('almanac.collections', [])))],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9][A-Za-z0-9._\/-]*$/'],
            'title' => ['required', 'string', 'max:500'],
            'source_type' => ['required', Rule::enum(SourceType::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            'language' => ['nullable', 'string', 'max:16'],
            'source_url' => ['nullable', 'required_if:source_type,url', 'url:https', 'max:4096'],
            'source_disk' => ['nullable', 'required_if:source_type,disk', 'string', 'max:255'],
            'source_path' => ['nullable', 'required_if:source_type,disk', 'string', 'max:1024'],
            'tarmac_document' => ['nullable', 'required_if:source_type,tarmac', 'string', 'max:64'],
            'public_url' => ['nullable', 'url', 'max:4096'],
            'mime_type' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', Rule::enum(DocumentStatus::class)],
            'visibility' => ['nullable', Rule::enum(DocumentVisibility::class)],
            'principals' => ['sometimes', 'array', 'max:200'],
            'principals.*' => ['string', 'max:255'],
            'effective_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'source_updated_at' => ['nullable', 'date'],
            'external_source' => ['nullable', 'required_with:external_id', 'string', 'max:255'],
            'external_id' => ['nullable', 'required_with:external_source', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:255'],
            'meta' => ['sometimes', 'array'],
            'owners' => ['sometimes', 'array', 'max:200'],
            ...self::nested('owners.*.', OwnerData::rules()),
            'terms' => ['sometimes', 'array'],
            'terms.*' => ['array', 'max:200'],
            'terms.*.*' => ['string', 'max:255'],
        ];
    }

    /**
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private static function nested(string $prefix, array $rules): array
    {
        $nested = [];

        foreach ($rules as $key => $rule) {
            $nested[$prefix.$key] = $rule;
        }

        return $nested;
    }
}
