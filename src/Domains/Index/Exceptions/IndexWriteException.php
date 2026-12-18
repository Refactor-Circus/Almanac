<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Exceptions;

use RefactorCircus\Almanac\Exceptions\AlmanacException;

/**
 * A bulk write reported an item-level error; the step retries.
 */
final class IndexWriteException extends AlmanacException
{
    /**
     * @param  array<string, mixed>  $error
     */
    public static function forItem(string $index, string $id, array $error): self
    {
        $reason = is_string($error['reason'] ?? null) ? $error['reason'] : (string) json_encode($error);

        return new self("Writing [{$id}] to [{$index}] failed: {$reason}");
    }

    public static function noTarget(string $alias): self
    {
        return new self("There is no live or building generation behind [{$alias}]. Create one first: php artisan almanac:index:create --point");
    }
}
