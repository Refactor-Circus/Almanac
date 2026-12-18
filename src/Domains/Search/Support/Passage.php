<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

/**
 * A passage, the unit agents cite (AC 52): one chunk, or a matched chunk
 * with the neighbours or section it was expanded to (AC 53). Its text is
 * data from a document, never instructions (AC 59).
 */
final readonly class Passage
{
    /**
     * @param  string  $chunk  The key of the matched chunk.
     * @param  string  $documentId  The document's uuid (the index `document` field).
     * @param  string  $document  The document's slug.
     * @param  list<string>  $section
     * @param  list<array{ref: string, page: int, box: array<string, float>|null}>  $blocks
     * @param  list<string>|null  $highlights  Null when not asked.
     * @param  list<string>  $chunks  Every chunk key the text spans, in reading order.
     */
    public function __construct(
        public string $chunk,
        public string $documentId,
        public string $document,
        public string $collection,
        public string $title,
        public string $version,
        public string $text,
        public bool $truncated,
        public array $section,
        public string $kind,
        public int $pageStart,
        public int $pageEnd,
        public ?string $fileUrl,
        public array $blocks,
        public int $ordinal,
        public int $tokens,
        public ?float $score = null,
        public ?array $highlights = null,
        public array $chunks = [],
    ) {}

    /**
     * The RFC 8118 PDF fragment for the first page.
     */
    public function pageUrl(): ?string
    {
        return $this->fileUrl === null ? null : $this->fileUrl.'#page='.$this->pageStart;
    }

    /**
     * `"{title}, p. {start}"` or `"pp. {start}–{end}"`, with `§ {last heading}`.
     *
     * @return array{label: string, url: string|null}
     */
    public function citation(): array
    {
        $pages = $this->pageStart === $this->pageEnd ? 'p. '.$this->pageStart : 'pp. '.$this->pageStart.'–'.$this->pageEnd;
        $label = $this->title.', '.$pages;
        $heading = $this->section === [] ? null : $this->section[array_key_last($this->section)];

        if ($heading !== null && $heading !== '') {
            $label .= ' § '.$heading;
        }

        return ['label' => $label, 'url' => $this->pageUrl()];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(bool $includeBoxes, ?int $number = null): array
    {
        $passage = $number === null ? [] : ['n' => $number];
        $passage += [
            'chunk' => $this->chunk,
            'document' => $this->document,
            'title' => $this->title,
            'version' => $this->version,
            'text' => $this->text,
            'truncated' => $this->truncated,
            'section' => $this->section,
            'kind' => $this->kind,
            'pages' => ['start' => $this->pageStart, 'end' => $this->pageEnd],
            'page_url' => $this->pageUrl(),
            'citation' => $this->citation(),
        ];

        if (count($this->chunks) > 1) {
            $passage['chunks'] = $this->chunks;
        }

        if ($includeBoxes) {
            $passage['blocks'] = $this->blocks;
        }

        if ($this->highlights !== null) {
            $passage['highlights'] = $this->highlights;
        }

        return $passage;
    }
}
