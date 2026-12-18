<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Services;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Almanac\Domains\Index\Contracts\InferenceWarmer;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Exceptions\SearchClusterException;

/**
 * Warms an endpoint with one inference request through the SearchClient,
 * whose adapter calls the connection's native client (AC 92). The request
 * carries a server-side `timeout` (`warm.request_timeout`) below the
 * connection's HTTP timeout, so a cold endpoint answers "not yet" instead of
 * hanging the client.
 */
final class StretchInferenceWarmer implements InferenceWarmer
{
    public function __construct(
        private readonly SearchClient $client,
        private readonly Repository $config,
    ) {}

    public function warm(string $inferenceId): bool
    {
        $timeout = $this->config->get('almanac.warm.request_timeout');

        try {
            $this->client->inference($inferenceId, ['warm'], is_string($timeout) && $timeout !== '' ? $timeout : null);
        } catch (SearchClusterException) {
            return false;
        }

        return true;
    }
}
