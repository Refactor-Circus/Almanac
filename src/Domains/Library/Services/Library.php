<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Library\Services;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;
use RefactorCircus\Almanac\Domains\Library\Support\Field;

/**
 * The library as configured: its collections, owner types and taxonomies.
 * Read from config on every call, so a test or a host that changes config at
 * runtime is seen at once.
 */
final class Library
{
    public function __construct(private readonly Repository $config) {}

    /**
     * @return array<string, Collection>
     */
    public function collections(): array
    {
        $collections = [];
        $hosts = array_values(array_filter((array) $this->config->get('almanac.fetch.allowed_hosts', []), is_string(...)));

        foreach ((array) $this->config->get('almanac.collections', []) as $key => $config) {
            if (is_string($key) && is_array($config)) {
                $collections[$key] = Collection::fromConfig($key, $config, $hosts);
            }
        }

        return $collections;
    }

    public function find(?string $key): ?Collection
    {
        return $key === null ? null : ($this->collections()[$key] ?? null);
    }

    /**
     * The named collection, or the default one when none is named; an
     * unknown one is refused under the given field.
     */
    public function collection(?string $key = null, string $field = 'collection'): Collection
    {
        $key ??= $this->defaultCollection();
        $collection = $this->find($key);

        if ($collection === null) {
            throw ValidationException::withMessages([$field => $key === null
                ? 'Name a collection; there is no default collection.'
                : "The collection [{$key}] does not exist."]);
        }

        return $collection;
    }

    public function defaultCollection(): ?string
    {
        $default = $this->config->get('almanac.search.default_collection');

        if (is_string($default) && $default !== '') {
            return $default;
        }

        $keys = array_keys($this->collections());

        return count($keys) === 1 ? $keys[0] : null;
    }

    /**
     * Every configured owner type.
     *
     * @return array<string, Field>
     */
    public function ownerTypes(): array
    {
        return $this->fields('almanac.owners', true);
    }

    /**
     * Every configured taxonomy.
     *
     * @return array<string, Field>
     */
    public function taxonomies(): array
    {
        return $this->fields('almanac.taxonomies', false);
    }

    /**
     * The owner types and taxonomies a collection carries, by key.
     *
     * @return array<string, Field>
     */
    public function fieldsOf(Collection $collection): array
    {
        $fields = [];
        $owners = $this->ownerTypes();
        $taxonomies = $this->taxonomies();

        foreach ($collection->ownerTypes as $type) {
            if (isset($owners[$type])) {
                $fields[$type] = $owners[$type];
            }
        }

        foreach ($collection->taxonomies as $taxonomy) {
            if (isset($taxonomies[$taxonomy])) {
                $fields[$taxonomy] = $taxonomies[$taxonomy];
            }
        }

        return $fields;
    }

    /**
     * Every owner type and taxonomy of every collection: the fields the
     * index mapping carries.
     *
     * @return array<string, Field>
     */
    public function allFields(): array
    {
        return [...$this->ownerTypes(), ...$this->taxonomies()];
    }

    /**
     * @return array<string, Field>
     */
    private function fields(string $key, bool $isOwner): array
    {
        $fields = [];

        foreach ((array) $this->config->get($key, []) as $name => $config) {
            if (is_string($name)) {
                $fields[$name] = Field::fromConfig($name, $isOwner, is_array($config) ? $config : []);
            }
        }

        return $fields;
    }
}
