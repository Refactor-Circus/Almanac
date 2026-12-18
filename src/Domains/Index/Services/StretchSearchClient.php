<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Index\Services;

use Closure;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Elastic\Elasticsearch\Response\Elasticsearch;
use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Exceptions\SearchClusterException;
use RefactorCircus\Stretch\Domains\Connection\Contracts\ClientContract;
use RefactorCircus\Stretch\Domains\Connection\Services\ElasticsearchManager;
use RefactorCircus\Stretch\Stretch;
use Throwable;

/**
 * The SearchClient on Stretch: `Stretch::connection()` for what Stretch's
 * client offers, and the connection's native client for what it does not
 * yet (alias targets, inference, info; AC 92).
 */
final class StretchSearchClient implements SearchClient
{
    public function __construct(
        private readonly Stretch $stretch,
        private readonly ElasticsearchManager $manager,
        private readonly Repository $config,
    ) {}

    public function search(string $index, array $body): array
    {
        return $this->run('search', fn (): array => $this->read()->search(['index' => $index, 'body' => $body]));
    }

    public function msearch(string $index, array $bodies): array
    {
        $lines = [];

        foreach ($bodies as $body) {
            $lines[] = ['index' => $index];
            $lines[] = $body;
        }

        $response = $this->run('msearch', fn (): array => $this->read()->msearch(['body' => $lines]));
        $responses = is_array($response['responses'] ?? null) ? $response['responses'] : [];

        return array_values(array_map(fn (mixed $item): array => is_array($item) ? $item : [], $responses));
    }

    public function bulk(array $operations): array
    {
        return $this->run('bulk', fn (): array => $this->write()->bulk(['body' => $operations]));
    }

    public function ids(string $index, string $field, string $value): array
    {
        $ids = [];
        $after = null;

        do {
            $body = ['size' => 1000, '_source' => false, 'query' => ['term' => [$field => $value]], 'sort' => [['_id' => 'asc']]];

            if ($after !== null) {
                $body['search_after'] = $after;
            }

            $hits = $this->run('ids', fn (): array => $this->write()->search(['index' => $index, 'body' => $body]))['hits']['hits'] ?? [];
            $hits = is_array($hits) ? $hits : [];

            foreach ($hits as $hit) {
                if (is_array($hit) && is_string($hit['_id'] ?? null)) {
                    $ids[] = $hit['_id'];
                    $after = is_array($hit['sort'] ?? null) ? $hit['sort'] : null;
                }
            }
        } while (count($hits) === 1000 && $after !== null);

        return $ids;
    }

    public function deleteWhere(string $index, string $field, string $value): int
    {
        $response = $this->run('delete_by_query', fn (): array => $this->write()->deleteByQuery([
            'index' => $index,
            'body' => ['query' => ['term' => [$field => $value]]],
            'conflicts' => 'proceed',
            'refresh' => true,
        ]));

        return is_int($response['deleted'] ?? null) ? $response['deleted'] : 0;
    }

    public function createIndex(string $name, array $body): void
    {
        $this->run('create_index', fn (): array => $this->write()->createIndex($name, $body));
    }

    public function deleteIndex(string $name): void
    {
        $this->run('delete_index', fn (): array => $this->write()->deleteIndex($name));
    }

    public function indexExists(string $name): bool
    {
        return $this->run('index_exists', fn (): array => ['exists' => $this->write()->indexExists($name)])['exists'] === true;
    }

    public function isConcreteIndex(string $name): bool
    {
        return $this->indexExists($name) && $this->aliasTargets($name) === [];
    }

    public function aliasTargets(string $alias): array
    {
        try {
            $response = $this->native()->indices()->getAlias(['name' => $alias]);
        } catch (ClientResponseException $exception) {
            if ($exception->getCode() === 404) {
                return [];
            }

            throw SearchClusterException::during('get_alias', $exception);
        } catch (Throwable $exception) {
            throw SearchClusterException::during('get_alias', $exception);
        }

        $indices = $response instanceof Elasticsearch ? $response->asArray() : [];

        return array_values(array_filter(array_keys($indices), is_string(...)));
    }

    public function updateAliases(array $actions): void
    {
        $this->run('update_aliases', fn (): array => $this->write()->updateAliases($actions));
    }

    public function mapping(string $index): array
    {
        return $this->run('get_mapping', fn (): array => $this->read()->getMapping($index));
    }

    public function putSynonyms(string $set, array $rules): void
    {
        $this->run('put_synonyms', fn (): array => $this->write()->putSynonym($set, $rules, ['refresh' => true]));
    }

    public function inference(string $inferenceId, array $input, ?string $timeout = null): array
    {
        $params = ['inference_id' => $inferenceId, 'body' => ['input' => $input]];

        if ($timeout !== null) {
            $params['timeout'] = $timeout;
        }

        try {
            $response = $this->native()->inference()->inference($params);
        } catch (Throwable $exception) {
            throw SearchClusterException::during('inference', $exception);
        }

        return $response instanceof Elasticsearch ? $response->asArray() : [];
    }

    public function inferenceEndpoint(string $inferenceId): ?array
    {
        try {
            $response = $this->native()->inference()->get(['inference_id' => $inferenceId]);
        } catch (ClientResponseException $exception) {
            if ($exception->getCode() === 404) {
                return null;
            }

            throw SearchClusterException::during('get_inference', $exception);
        } catch (Throwable $exception) {
            throw SearchClusterException::during('get_inference', $exception);
        }

        return $response instanceof Elasticsearch ? $response->asArray() : null;
    }

    public function info(): array
    {
        try {
            $response = $this->native()->info();
        } catch (Throwable $exception) {
            throw SearchClusterException::during('info', $exception);
        }

        return $response instanceof Elasticsearch ? $response->asArray() : [];
    }

    private function read(): ClientContract
    {
        return $this->stretch->connection($this->readConnection())->client();
    }

    private function write(): ClientContract
    {
        return $this->stretch->connection($this->writeConnection())->client();
    }

    private function native(): Client
    {
        return $this->manager->connection($this->writeConnection());
    }

    private function readConnection(): string
    {
        $connection = $this->config->get('almanac.index.connection');

        return is_string($connection) && $connection !== '' ? $connection : 'default';
    }

    private function writeConnection(): string
    {
        $connection = $this->config->get('almanac.index.write_connection');

        return is_string($connection) && $connection !== '' ? $connection : $this->readConnection();
    }

    /**
     * @param  Closure(): array<mixed>  $call
     * @return array<string, mixed>
     */
    private function run(string $operation, Closure $call): array
    {
        try {
            /** @var array<string, mixed> */
            return $call();
        } catch (SearchClusterException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw SearchClusterException::during($operation, $exception);
        }
    }
}
