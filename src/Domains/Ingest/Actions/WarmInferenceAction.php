<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Actions;

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Almanac\Domains\Index\Contracts\InferenceWarmer;
use RefactorCircus\Almanac\Domains\Index\Support\Pipeline;
use RefactorCircus\Almanac\Domains\Ingest\Events\InferenceWarmedActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\InferenceWarmingActionEvent;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Ask every inference endpoint the pipeline writes with for one inference
 * (AC 31). `ready` is true when all answered, or when `warm.enabled` is off.
 * Flows retry it through the WarmsInference concern.
 */
final class WarmInferenceAction extends Action
{
    public function __construct(
        private readonly InferenceWarmer $warmer,
        private readonly Repository $config,
    ) {}

    /**
     * @return array{ready: bool, endpoints: array<string, bool>}
     */
    protected function handle(): array
    {
        InferenceWarmingActionEvent::dispatch();

        $endpoints = [];

        if ($this->config->get('almanac.warm.enabled') !== false) {
            foreach (array_unique(Pipeline::fromConfig()->writeEndpoints()) as $endpoint) {
                $endpoints[$endpoint] = $this->warmer->warm($endpoint);
            }
        }

        $ready = ! in_array(false, $endpoints, true);

        InferenceWarmedActionEvent::dispatch($ready, $endpoints);

        return ['ready' => $ready, 'endpoints' => $endpoints];
    }
}
