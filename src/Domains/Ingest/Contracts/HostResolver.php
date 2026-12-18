<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Contracts;

/**
 * Resolves a host name to the addresses a request would reach, so the
 * SafeFetcher can refuse private, loopback and link-local ones (AC 32).
 */
interface HostResolver
{
    /**
     * @return list<string> IPv4 and IPv6 addresses; [] when the name does not resolve.
     */
    public function resolve(string $host): array;
}
