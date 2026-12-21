<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use Closure;

/**
 * Keeps a tool's structured answer under `mcp.max_output_bytes` (AC 63):
 * items are dropped from the end of its list until the JSON fits.
 */
final class OutputBudget
{
    public const int DEFAULT_BYTES = 48 * 1024;

    public static function limit(): int
    {
        $bytes = config('almanac.mcp.max_output_bytes');

        return is_int($bytes) && $bytes > 0 ? $bytes : self::DEFAULT_BYTES;
    }

    /**
     * The payload with as few items dropped as fit, and how many were.
     *
     * @param  Closure(int): array<string, mixed>  $payload  The payload without its last N items.
     * @return array{0: array<string, mixed>, 1: int}
     */
    public static function fit(Closure $payload, int $items): array
    {
        $limit = self::limit();

        for ($dropped = 0; $dropped < $items; $dropped++) {
            $built = $payload($dropped);

            if (self::bytes($built) <= $limit) {
                return [$built, $dropped];
            }
        }

        return [$payload($items), $items];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function bytes(array $payload): int
    {
        return strlen((string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
