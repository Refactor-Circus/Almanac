<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use RefactorCircus\Almanac\Exceptions\ConfigurationException;

/**
 * The chunking settings in force for a collection: `almanac.chunking` with
 * the collection's `chunker` overrides. Their hash is a version's
 * `chunker_hash`, so a settings change is seen as a re-chunk (D-015).
 */
final readonly class ChunkerSettings
{
    public function __construct(
        public int $targetTokens = 350,
        public int $maxTokens = 512,
        public int $overlapTokens = 50,
        public int $splitLevel = 2,
        public string $chunker = 'structured',
    ) {}

    /**
     * @param  array<string, mixed>  $overrides  A collection's `chunker` config.
     */
    public static function fromConfig(array $overrides = []): self
    {
        $config = [...(array) config('almanac.chunking', []), ...$overrides];
        $int = static fn (string $key, int $default): int => is_numeric($config[$key] ?? null) ? (int) $config[$key] : $default;

        $settings = new self(
            targetTokens: $int('target_tokens', 350),
            maxTokens: $int('max_tokens', 512),
            overlapTokens: $int('overlap_tokens', 50),
            splitLevel: max(1, min(6, $int('split_level', 2))),
        );

        $window = config('almanac.index.inference.semantic.max_input_tokens');

        if (is_numeric($window) && $settings->maxTokens > (int) $window) {
            throw ConfigurationException::forEntry('almanac.chunking.max_tokens', "not exceed the embedding endpoint's input window of {$window} tokens (almanac.index.inference.semantic.max_input_tokens), or text would be truncated silently");
        }

        if ($settings->targetTokens > $settings->maxTokens || $settings->overlapTokens >= $settings->targetTokens || $settings->targetTokens < 1) {
            throw ConfigurationException::forEntry('almanac.chunking', 'keep 0 <= overlap_tokens < target_tokens <= max_tokens');
        }

        return $settings;
    }

    public function withChunker(string $chunker): self
    {
        return new self($this->targetTokens, $this->maxTokens, $this->overlapTokens, $this->splitLevel, $chunker);
    }

    public function hash(): string
    {
        return hash('sha256', (string) json_encode([
            'chunker' => $this->chunker,
            'target' => $this->targetTokens,
            'max' => $this->maxTokens,
            'overlap' => $this->overlapTokens,
            'split_level' => $this->splitLevel,
        ]));
    }
}
