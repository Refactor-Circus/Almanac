<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Document\Services;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Document\Contracts\OwnerResolver;
use RefactorCircus\Almanac\Domains\Document\Support\ResolvedOwner;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;

/**
 * Owners that are rows of an Eloquent model: `model`, `key_column` (the
 * model's key by default) and `label_attribute` (`name` by default).
 */
final class ModelOwnerResolver implements OwnerResolver
{
    public function resolve(string $type, string $key, array $options): ?ResolvedOwner
    {
        $class = $options['model'] ?? null;

        if (! is_string($class) || ! is_subclass_of($class, Model::class)) {
            throw ConfigurationException::forEntry("almanac.owners.{$type}.model", 'name an Eloquent model class');
        }

        $model = new $class;
        $column = is_string($options['key_column'] ?? null) ? $options['key_column'] : $model->getKeyName();
        $attribute = is_string($options['label_attribute'] ?? null) ? $options['label_attribute'] : 'name';
        $found = $class::query()->where($column, $key)->first();

        if (! $found instanceof Model) {
            return null;
        }

        $label = $found->getAttribute($attribute);

        return new ResolvedOwner(is_scalar($label) ? (string) $label : $key);
    }
}
