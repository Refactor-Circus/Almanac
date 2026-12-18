<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Support;

use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Library\Enums\CollectionKind;

/**
 * A collection as configured under `almanac.collections` (D-002).
 */
final readonly class Collection
{
    /**
     * @param  list<string>  $languages
     * @param  list<string>  $ownerTypes
     * @param  list<string>  $taxonomies
     * @param  list<string>  $publishableTypes
     * @param  list<string>  $mimes
     * @param  list<DocumentVisibility>  $allowVisibilities
     * @param  array<string, mixed>  $chunker
     * @param  list<string>  $allowedHosts
     * @param  array<string, mixed>|null  $tool
     */
    public function __construct(
        public string $key,
        public CollectionKind $kind,
        public string $label,
        public array $languages,
        public array $ownerTypes,
        public array $taxonomies,
        public array $publishableTypes,
        public array $mimes,
        public DocumentVisibility $visibilityDefault,
        public array $allowVisibilities,
        public ?string $parser,
        public array $chunker,
        public ?string $synonyms,
        public bool $redact,
        public array $allowedHosts,
        public ?string $disk,
        public string $prefix,
        public ?array $tool,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     * @param  list<string>  $defaultHosts
     */
    public static function fromConfig(string $key, array $config, array $defaultHosts = []): self
    {
        $strings = static fn (mixed $value): array => array_values(array_filter(is_array($value) ? $value : [], is_string(...)));
        $languages = $strings($config['languages'] ?? []);
        $default = DocumentVisibility::tryFrom((string) ($config['visibility_default'] ?? 'public')) ?? DocumentVisibility::Public;
        $allowed = array_values(array_filter(array_map(DocumentVisibility::tryFrom(...), $strings($config['allow_visibilities'] ?? []))));
        $fetch = is_array($config['fetch'] ?? null) ? $config['fetch'] : [];
        $hosts = $strings($fetch['allowed_hosts'] ?? []);

        return new self(
            key: $key,
            kind: CollectionKind::tryFrom((string) ($config['kind'] ?? 'documents')) ?? CollectionKind::Documents,
            label: is_string($config['label'] ?? null) ? $config['label'] : ucfirst($key),
            languages: $languages === [] ? ['en'] : $languages,
            ownerTypes: $strings($config['owner_types'] ?? []),
            taxonomies: $strings($config['taxonomies'] ?? []),
            publishableTypes: $strings($config['publishable_types'] ?? []),
            mimes: $strings($config['mimes'] ?? []),
            visibilityDefault: $default,
            allowVisibilities: $allowed === [] ? [$default] : $allowed,
            parser: is_string($config['parser'] ?? null) ? $config['parser'] : null,
            chunker: is_array($config['chunker'] ?? null) ? $config['chunker'] : [],
            synonyms: is_string($config['synonyms'] ?? null) && $config['synonyms'] !== '' ? $config['synonyms'] : null,
            redact: ($config['redact'] ?? false) === true,
            allowedHosts: $hosts === [] ? $defaultHosts : $hosts,
            disk: is_string($config['disk'] ?? null) ? $config['disk'] : null,
            prefix: trim(is_string($config['prefix'] ?? null) ? $config['prefix'] : '', '/'),
            tool: is_array($config['tool'] ?? null) ? $config['tool'] : null,
        );
    }

    public function defaultLanguage(): string
    {
        return $this->languages[0];
    }

    /**
     * Whether documents here can be anything other than public (D-017).
     */
    public function publicOnly(): bool
    {
        return $this->allowVisibilities === [DocumentVisibility::Public];
    }

    public function allows(DocumentVisibility $visibility): bool
    {
        return in_array($visibility, $this->allowVisibilities, true);
    }
}
