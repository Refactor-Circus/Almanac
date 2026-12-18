<?php

declare(strict_types=1);

use Illuminate\Contracts\Config\Repository;
use RefactorCircus\Almanac\Domains\Index\Exceptions\SearchClusterException;
use RefactorCircus\Almanac\Domains\Index\Services\StretchSearchClient;
use RefactorCircus\Stretch\Domains\Connection\Contracts\ClientContract;
use RefactorCircus\Stretch\Domains\Connection\Services\ElasticsearchManager;
use RefactorCircus\Stretch\Exceptions\StretchException;
use RefactorCircus\Stretch\Stretch;

/**
 * The adapter over a mocked Stretch client: no cluster is reached.
 */
function stretchSearchClient(ClientContract $client): StretchSearchClient
{
    $stretch = Mockery::mock(Stretch::class);
    $stretch->shouldReceive('connection')->with('write-node')->andReturnSelf();
    $stretch->shouldReceive('client')->andReturn($client);

    config()->set('almanac.index.write_connection', 'write-node');

    return new StretchSearchClient($stretch, Mockery::mock(ElasticsearchManager::class), app(Repository::class));
}

it('reads alias targets and runs inference through the Stretch client', function (): void {
    $client = Mockery::mock(ClientContract::class);
    $client->shouldReceive('aliasTargets')->once()->with('almanac')->andReturn(['almanac-202612181321']);
    $client->shouldReceive('aliasTargets')->once()->with('missing')->andReturn([]);
    $client->shouldReceive('inference')->once()->with('almanac-elser', ['warm'], null, [], '20s')->andReturn(['sparse_embedding' => []]);

    $adapter = stretchSearchClient($client);

    expect($adapter->aliasTargets('almanac'))->toBe(['almanac-202612181321'])
        ->and($adapter->aliasTargets('missing'))->toBe([])
        ->and($adapter->inference('almanac-elser', ['warm'], '20s'))->toBe(['sparse_embedding' => []]);
});

it('reports a Stretch failure as a cluster failure naming the operation', function (string $operation, Closure $call): void {
    $client = Mockery::mock(ClientContract::class);
    $client->shouldReceive('aliasTargets', 'inference')->andThrow(new StretchException('No alive nodes', 0));

    expect(fn (): mixed => $call(stretchSearchClient($client)))->toThrow(SearchClusterException::class, $operation);
})->with([
    'alias targets' => ['get_alias', fn (StretchSearchClient $adapter): array => $adapter->aliasTargets('almanac')],
    'inference' => ['inference', fn (StretchSearchClient $adapter): array => $adapter->inference('almanac-elser', ['warm'])],
]);
