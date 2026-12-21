<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Services;

use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Exceptions\InferenceNotReadyException;
use RefactorCircus\Almanac\Domains\Index\Exceptions\SearchClusterException;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Support\Pipeline;
use Throwable;

/**
 * Checks the cluster against what config turns on (AC 5), without writing:
 * the version, each inference endpoint (exists and answers), and that the
 * alias, the generations and their mapping hashes agree with the database.
 * Features the cluster cannot be asked about directly are checked by
 * version and listed as such.
 */
final class Doctor
{
    public const string MINIMUM_VERSION = '9.1.0';

    public function __construct(private readonly SearchClient $client) {}

    /**
     * @return list<array{check: string, status: 'ok'|'fail'|'warn', message: string}>
     */
    public function run(): array
    {
        $checks = [];

        try {
            $version = $this->client->info()['version']['number'] ?? null;
        } catch (SearchClusterException $exception) {
            return [['check' => 'cluster', 'status' => 'fail', 'message' => $exception->getMessage()]];
        }

        $version = is_string($version) ? $version : '0.0.0';
        $supported = version_compare($version, self::MINIMUM_VERSION, '>=');
        $checks[] = $this->check('cluster version', $supported, "Elasticsearch {$version}".($supported ? '' : '; Almanac needs '.self::MINIMUM_VERSION.' or later (rrf with filter, collapse under a retriever, semantic_text with chunking_settings none).'));

        if (config('almanac.search.rrf.weights') !== null && config('almanac.search.rrf.weights') !== []) {
            $checks[] = $this->check('rrf weights', version_compare($version, '9.2.0', '>='), 'Weighted rrf needs Elasticsearch 9.2 or later (search.rrf.weights).');
        }

        try {
            $endpoints = Pipeline::inference();
        } catch (InferenceNotReadyException $exception) {
            $endpoints = [];
            $checks[] = ['check' => 'inference', 'status' => 'fail', 'message' => $exception->getMessage()];
        }

        foreach ($endpoints as $role => $id) {
            $checks[] = $this->endpoint($role, $id);
        }

        return [...$checks, ...$this->generations()];
    }

    /**
     * @return array{check: string, status: 'ok'|'fail'|'warn', message: string}
     */
    private function endpoint(string $role, string $id): array
    {
        try {
            if ($this->client->inferenceEndpoint($id) === null) {
                $what = $role === 'rerank' ? 'reranking is on but the cluster has no endpoint' : "the {$role} endpoint does not exist:";

                return ['check' => "inference {$role}", 'status' => 'fail', 'message' => ucfirst($what)." [{$id}]."];
            }

            if ($role !== 'rerank') {
                $this->client->inference($id, ['almanac doctor'], '30s');
            }
        } catch (Throwable $exception) {
            return ['check' => "inference {$role}", 'status' => 'fail', 'message' => "[{$id}] did not answer: {$exception->getMessage()}"];
        }

        return ['check' => "inference {$role}", 'status' => 'ok', 'message' => "[{$id}] exists".($role === 'rerank' ? '.' : ' and answers.')];
    }

    /**
     * @return list<array{check: string, status: 'ok'|'fail'|'warn', message: string}>
     */
    private function generations(): array
    {
        $alias = ChunkWriter::alias();
        $checks = [];
        $live = IndexGenerationModel::live($alias);
        $targets = $this->client->aliasTargets($alias);

        if ($live === null) {
            $checks[] = ['check' => 'alias', 'status' => 'warn', 'message' => "No generation is live behind [{$alias}]. Run: php artisan almanac:index:create --point"];
        } else {
            $checks[] = $this->check('alias', $targets === [$live->name], "[{$alias}] points at [".implode(', ', $targets)."]; the database says [{$live->name}].");
        }

        $hash = null;

        try {
            $hash = Pipeline::fromConfig()->hash();
        } catch (Throwable) {
            // Reported by the inference check above.
        }

        foreach (IndexGenerationModel::query()->forAlias($alias)->writeTargets()->orderBy('id')->get() as $generation) {
            if (! $this->client->indexExists($generation->name)) {
                $checks[] = ['check' => "generation {$generation->name}", 'status' => 'fail', 'message' => 'The index does not exist.'];

                continue;
            }

            $mapping = $this->client->mapping($generation->name);
            $meta = $mapping[$generation->name]['mappings']['_meta']['almanac']['pipeline_hash'] ?? null;
            $agrees = $meta === $generation->pipeline_hash;
            $current = $hash === null || $generation->pipeline_hash === $hash;

            $checks[] = $this->check(
                "generation {$generation->name}",
                $agrees && $current,
                ! $agrees ? 'The index mapping does not carry the pipeline hash the database recorded.' : ($current ? "{$generation->status->value}, mapping agrees with the database." : 'Config has changed since this generation was built. Create a new generation, backfill it, evaluate it and point the alias.'),
            );
        }

        return $checks;
    }

    /**
     * @return array{check: string, status: 'ok'|'fail', message: string}
     */
    private function check(string $check, bool $passed, string $message): array
    {
        return ['check' => $check, 'status' => $passed ? 'ok' : 'fail', 'message' => $message];
    }
}
