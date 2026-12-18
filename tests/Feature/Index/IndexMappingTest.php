<?php

declare(strict_types=1);

use RefactorCircus\Almanac\Domains\Index\Exceptions\InferenceNotReadyException;
use RefactorCircus\Almanac\Domains\Index\Support\IndexMapping;
use RefactorCircus\Almanac\Domains\Index\Support\Pipeline;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Exceptions\ConfigurationException;

it('maps one chunk per strict document with a semantic field that embeds exactly the passage', function (): void {
    $mapping = IndexMapping::for(app(Library::class));
    $properties = $mapping['mappings']['properties'];

    expect($mapping['mappings']['dynamic'])->toBe('strict')
        ->and($properties['passage_semantic'])->toBe(['type' => 'semantic_text', 'inference_id' => 'almanac-elser', 'chunking_settings' => ['strategy' => 'none']])
        ->and($properties['passage']['copy_to'])->toBe(['passage_semantic'])
        ->and($properties['passage']['analyzer'])->toBe('english')
        ->and($properties['passage']['fields']['exact']['analyzer'])->toBe('almanac_exact')
        ->and($properties['blocks'])->toBe(['type' => 'object', 'enabled' => false])
        ->and($properties['manufacturer']['fields']['keyword'])->toBe(['type' => 'keyword', 'ignore_above' => 256])
        ->and(array_keys($properties))->toContain('principals', 'visibility', 'type', 'topic', 'product_line');
});

it('adds a language subfield per extra language and an updateable synonym analyzer per set', function (): void {
    config()->set('almanac.collections.manuals.languages', ['en', 'fr']);
    config()->set('almanac.collections.manuals.synonyms', 'hardware');

    $mapping = IndexMapping::for(app(Library::class));

    expect($mapping['mappings']['properties']['passage']['fields']['fr'])->toBe(['type' => 'text', 'analyzer' => 'french'])
        ->and($mapping['settings']['analysis']['filter']['almanac_synonyms_hardware'])->toBe(['type' => 'synonym_graph', 'synonyms_set' => 'hardware', 'updateable' => true])
        ->and($mapping['settings']['analysis']['analyzer'])->toHaveKey(IndexMapping::synonymAnalyzer('hardware'));
});

it('changes the pipeline hash with the inference endpoint, fields and chunker, not with reranking', function (): void {
    $hash = Pipeline::fromConfig()->hash();

    config()->set('almanac.search.rerank', ['enabled' => true, 'inference_id' => 'rerank-v1']);
    expect(Pipeline::fromConfig()->hash())->toBe($hash);

    config()->set('almanac.collections.manuals.chunker', ['target_tokens' => 200]);
    expect(Pipeline::fromConfig()->hash())->not->toBe($hash);

    config()->set('almanac.collections.manuals.chunker', []);
    config()->set('almanac.index.inference.semantic.id', 'e5');
    expect(Pipeline::fromConfig()->hash())->not->toBe($hash);
});

it('refuses an unnamed inference endpoint and chunks larger than its window', function (): void {
    config()->set('almanac.index.inference.semantic.id', ' ');
    expect(fn () => Pipeline::fromConfig())->toThrow(InferenceNotReadyException::class);

    config()->set('almanac.index.inference.semantic.id', 'almanac-elser');
    config()->set('almanac.chunking.max_tokens', 1024);
    expect(fn () => Pipeline::fromConfig())->toThrow(ConfigurationException::class, 'max_input_tokens');
});

it('loads a synonym set from a file of rules, skipping blank lines and comments', function (): void {
    $file = (string) tempnam(sys_get_temp_dir(), 'almanac-synonyms-');
    file_put_contents($file, "# hardware terms\nBC, backcheck\n\ncloser => door closer\n");

    $this->artisan('almanac:synonyms:put', ['set' => 'hardware', 'file' => $file])
        ->expectsOutputToContain('Loaded 2 rules into [hardware].')
        ->assertSuccessful();
    unlink($file);

    expect($this->search->calls('putSynonyms'))->toBe([['hardware', [
        ['id' => 'r1', 'synonyms' => 'BC, backcheck'],
        ['id' => 'r2', 'synonyms' => 'closer => door closer'],
    ]]]);
});

it('refuses a synonym file it cannot read and loads nothing', function (): void {
    $this->artisan('almanac:synonyms:put', ['set' => 'hardware', 'file' => '/nonexistent/synonyms.txt'])
        ->assertFailed();

    expect($this->search->calls('putSynonyms'))->toBe([]);
});
