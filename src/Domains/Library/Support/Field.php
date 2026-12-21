<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Support;

use RefactorCircus\Almanac\Domains\Library\Enums\FieldMode;

/**
 * An owner type or a taxonomy as configured: its index field, the parameter
 * callers name it by, and whether it filters or boosts.
 */
final readonly class Field
{
    /**
     * @param  array<string, mixed>  $options  Resolver-specific options (owners only).
     */
    public function __construct(
        public string $key,
        public bool $isOwner,
        public string $field,
        public string $parameter,
        public FieldMode $mode,
        public string $label,
        public array $options = [],
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(string $key, bool $isOwner, array $config): self
    {
        $field = is_string($config['field'] ?? null) && $config['field'] !== '' ? $config['field'] : $key;

        return new self(
            key: $key,
            isOwner: $isOwner,
            field: $field,
            parameter: is_string($config['parameter'] ?? null) && $config['parameter'] !== '' ? $config['parameter'] : $field,
            mode: FieldMode::tryFrom((string) ($config['mode'] ?? 'filter')) ?? FieldMode::Filter,
            label: is_string($config['label'] ?? null) ? $config['label'] : str_replace('_', ' ', ucfirst($key)),
            options: $config,
        );
    }
}
