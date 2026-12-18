<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Actions\CreateGenerationAction;
use RefactorCircus\Almanac\Domains\Index\Actions\RetireGenerationAction;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Services\ChunkWriter;
use RefactorCircus\Almanac\Domains\Index\Services\Doctor;
use RefactorCircus\Almanac\Domains\Index\Services\StretchSearchClient;
use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;

/*
 * The opt-in suite against a real Elasticsearch 9.x cluster (AC 98, Q12).
 * Skipped unless ALMANAC_TEST_CLUSTER is set; it then needs STRETCH_HOST
 * (and credentials), ALMANAC_INFERENCE_ID and, for the rerank case,
 * ALMANAC_RERANK_INFERENCE_ID. It creates a uniquely named alias and
 * deletes what it created.
 */

beforeEach(function (): void {
    if (getenv('ALMANAC_TEST_CLUSTER') === false || getenv('ALMANAC_TEST_CLUSTER') === '') {
        $this->markTestSkipped('Set ALMANAC_TEST_CLUSTER to run against a real cluster.');
    }

    app()->forgetInstance(SearchClient::class);
    app()->singleton(SearchClient::class, StretchSearchClient::class);
    config()->set('stretch.connections.default.hosts', [(string) getenv('STRETCH_HOST')]);
    config()->set('almanac.index.inference.semantic.id', (string) getenv('ALMANAC_INFERENCE_ID'));
    config()->set('almanac.index.alias', 'almanac-test-'.bin2hex(random_bytes(4)));
    config()->set('almanac.lifecycle.require_eval', false);
});

afterEach(function (): void {
    if (getenv('ALMANAC_TEST_CLUSTER') === false || getenv('ALMANAC_TEST_CLUSTER') === '') {
        return;
    }

    foreach (app(ChunkWriter::class)->targets() as $generation) {
        $generation->forceFill(['status' => 'building'])->save();
        app(RetireGenerationAction::class)->execute($generation, true);
    }
});

it('passes the doctor and answers a hybrid, collapsed search', function (): void {
    app(CreateGenerationAction::class)->execute(null, true);
    $document = DocumentModel::factory()->published()->withChunks(3)->create()->refresh();
    app(ChunkWriter::class)->write($document, $document->currentVersion());
    sleep(2);

    expect(collect(app(Doctor::class)->run())->where('status', 'fail')->all())->toBe([]);

    $result = app(SearchDocumentsAction::class)->execute(SearchDocumentsData::from(['query' => 'paragraph', 'mode' => 'hybrid']), admin());

    expect($result->results)->not->toBeEmpty();

    if (getenv('ALMANAC_RERANK_INFERENCE_ID')) {
        config()->set('almanac.search.rerank', ['enabled' => true, 'inference_id' => (string) getenv('ALMANAC_RERANK_INFERENCE_ID'), 'window' => 10, 'allow_failures' => false]);
        expect(app(SearchDocumentsAction::class)->execute(SearchDocumentsData::from(['query' => 'paragraph']), admin())->reranked)->toBeTrue();
    }
})->group('cluster');
