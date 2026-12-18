<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Exceptions;

use RefactorCircus\Keystone\Exceptions\PackageException;

/**
 * Base of every exception Almanac throws, so callers can catch its failures
 * broadly or by their concrete class. Renders as JSON with its message; the
 * status is 409 unless a subclass sets another.
 */
abstract class AlmanacException extends PackageException {}
