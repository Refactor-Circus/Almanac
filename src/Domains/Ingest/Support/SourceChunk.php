<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Ingest\Support;

use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;

/**
 * One page of a DocumentSource: documents to register, the external ids
 * that are gone (withdrawn by `almanac:sync`), and the cursor of the next
 * page. `$externalSource` scopes the gone ids; null matches any source.
 */
final readonly class SourceChunk
{
    /**
     * @param  list<RegisterDocumentData>  $documents
     * @param  list<string>  $gone
     */
    public function __construct(
        public array $documents = [],
        public array $gone = [],
        public ?string $next = null,
        public bool $complete = false,
        public ?string $externalSource = null,
    ) {}

    /**
     * A page with more to come after `$next`.
     *
     * @param  list<RegisterDocumentData>  $documents
     * @param  list<string>  $gone
     */
    public static function of(array $documents, string $next, array $gone = [], ?string $externalSource = null): self
    {
        return new self($documents, $gone, $next, false, $externalSource);
    }

    /**
     * The last page.
     *
     * @param  list<RegisterDocumentData>  $documents
     * @param  list<string>  $gone
     */
    public static function last(array $documents = [], array $gone = [], ?string $externalSource = null): self
    {
        return new self($documents, $gone, null, true, $externalSource);
    }
}
