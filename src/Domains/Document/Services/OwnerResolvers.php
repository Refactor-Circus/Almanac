<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Services;

use Illuminate\Contracts\Container\Container;
use RefactorCircus\Almanac\Domains\Document\Contracts\OwnerResolver;
use RefactorCircus\Almanac\Domains\Document\Support\ResolvedOwner;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;

/**
 * Resolves an owner through its type's configured resolver: `config`,
 * `model`, or an OwnerResolver class from the container.
 */
final class OwnerResolvers
{
    public function __construct(
        private readonly Container $container,
        private readonly Library $library,
    ) {}

    public function resolve(string $type, string $key): ?ResolvedOwner
    {
        $field = $this->library->ownerTypes()[$type] ?? null;

        if ($field === null) {
            return null;
        }

        return $this->resolverFor($type, $field->options['resolver'] ?? 'config')->resolve($type, $key, $field->options);
    }

    private function resolverFor(string $type, mixed $resolver): OwnerResolver
    {
        $class = match ($resolver) {
            'config', null => ConfigOwnerResolver::class,
            'model' => ModelOwnerResolver::class,
            default => $resolver,
        };

        $instance = is_string($class) ? $this->container->make($class) : null;

        if (! $instance instanceof OwnerResolver) {
            throw ConfigurationException::forEntry("almanac.owners.{$type}.resolver", 'be config, model or an OwnerResolver class');
        }

        return $instance;
    }
}
