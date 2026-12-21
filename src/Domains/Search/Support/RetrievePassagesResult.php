<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

/**
 * What a passage retrieval returns (AC 53): `{search_id, passages, sources,
 * context?, truncated, reranked}`. Passages are numbered from 1 in rank
 * order; `sources` lists each cited document once.
 */
final readonly class RetrievePassagesResult
{
    /**
     * @param  list<Passage>  $passages
     * @param  list<array{document: string, title: string, url: string|null}>  $sources
     * @param  array<string, mixed>|null  $interpreted
     */
    public function __construct(
        public string $searchId,
        public string $collection,
        public array $passages,
        public array $sources,
        public ?string $context,
        public bool $truncated,
        public string $mode,
        public bool $reranked,
        public bool $rerankFailed,
        public bool $includeBoxes,
        public ?array $interpreted = null,
    ) {}

    /**
     * Each cited document once, in order of first citation.
     *
     * @param  list<Passage>  $passages
     * @return list<array{document: string, title: string, url: string|null}>
     */
    public static function sourcesOf(array $passages): array
    {
        $sources = [];

        foreach ($passages as $passage) {
            $sources[$passage->documentId] ??= ['document' => $passage->document, 'title' => $passage->title, 'url' => $passage->fileUrl];
        }

        return array_values($sources);
    }

    /**
     * One string for a prompt: each passage under its `[n]` marker and
     * citation, then the numbered sources.
     *
     * @param  list<Passage>  $passages
     * @param  list<array{document: string, title: string, url: string|null}>  $sources
     */
    public static function contextOf(array $passages, array $sources): string
    {
        $blocks = [];

        foreach ($passages as $index => $passage) {
            $blocks[] = '['.($index + 1).'] '.$passage->citation()['label']."\n".$passage->text;
        }

        $list = [];

        foreach ($sources as $index => $source) {
            $list[] = ($index + 1).'. '.$source['title'].($source['url'] === null ? '' : ' <'.$source['url'].'>');
        }

        return implode("\n\n", $blocks)."\n\nSources:\n".implode("\n", $list);
    }

    /**
     * The same result without its last `$count` passages, as when they do
     * not fit an output limit: the sources and the context follow, and it
     * is marked truncated.
     */
    public function withoutLast(int $count): self
    {
        if ($count <= 0) {
            return $this;
        }

        $passages = array_slice($this->passages, 0, max(0, count($this->passages) - $count));
        $sources = self::sourcesOf($passages);

        return new self(
            searchId: $this->searchId,
            collection: $this->collection,
            passages: $passages,
            sources: $sources,
            context: $this->context === null ? null : self::contextOf($passages, $sources),
            truncated: true,
            mode: $this->mode,
            reranked: $this->reranked,
            rerankFailed: $this->rerankFailed,
            includeBoxes: $this->includeBoxes,
            interpreted: $this->interpreted,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'search_id' => $this->searchId,
            'collection' => $this->collection,
            'passages' => array_map(fn (Passage $passage, int $index): array => $passage->toArray($this->includeBoxes, $index + 1), $this->passages, array_keys($this->passages)),
            'sources' => $this->sources,
            'truncated' => $this->truncated,
            'mode' => $this->mode,
            'reranked' => $this->reranked,
        ];

        if ($this->context !== null) {
            $result['context'] = $this->context;
        }

        if ($this->rerankFailed) {
            $result['rerank_failed'] = true;
        }

        if ($this->interpreted !== null) {
            $result['interpreted'] = $this->interpreted;
        }

        return $result;
    }
}
