<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Enums;

/**
 * Where a generation is in its life: filled while `building`, served while
 * `live`, kept (or deleted) once `retired`.
 */
enum GenerationStatus: string
{
    case Building = 'building';
    case Live = 'live';
    case Retired = 'retired';

    /**
     * Whether writes go to it (D-006).
     */
    public function isWriteTarget(): bool
    {
        return $this !== self::Retired;
    }
}
