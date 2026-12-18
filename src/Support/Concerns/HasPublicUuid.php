<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Support\Concerns;

use Illuminate\Support\Str;

/**
 * Gives a model the uuid it is addressed by on every surface, so internal
 * ids never leave the package.
 */
trait HasPublicUuid
{
    protected static function bootHasPublicUuid(): void
    {
        static::creating(function (self $model): void {
            if (! is_string($model->getAttribute('uuid')) || $model->getAttribute('uuid') === '') {
                $model->setAttribute('uuid', (string) Str::uuid7());
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
