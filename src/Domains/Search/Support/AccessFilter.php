<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Domains\Search\Support;

use RefactorCircus\Almanac\Domains\Document\Enums\DocumentVisibility;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;

/**
 * What an actor may read (D-017): the visibilities open to them, and the
 * principal tokens that open `restricted` documents. ScopedQuery turns it
 * into the one access clause every request carries.
 */
final readonly class AccessFilter
{
    /**
     * @param  list<DocumentVisibility>  $visibilities  Public and internal; restricted is decided by principals.
     * @param  list<string>  $principals
     * @param  bool  $unscoped  Reads everything: eval runs with `--unscoped` only (AC 71).
     */
    public function __construct(
        public array $visibilities,
        public array $principals = [],
        public bool $unscoped = false,
    ) {}

    /**
     * Reads every document whatever its visibility: for an operator's
     * unscoped eval run, never for a caller's request.
     */
    public static function everything(): self
    {
        return new self(DocumentVisibility::cases(), [], true);
    }

    /**
     * Reads nothing: a guest while guests are off.
     */
    public static function nothing(): self
    {
        return new self([]);
    }

    public static function publicOnly(): self
    {
        return new self([DocumentVisibility::Public]);
    }

    public function readsNothing(): bool
    {
        return ! $this->unscoped && $this->visibilities === [] && $this->principals === [];
    }

    public function allows(DocumentModel $document): bool
    {
        if ($this->unscoped) {
            return true;
        }

        if ($document->visibility === DocumentVisibility::Restricted) {
            return array_intersect($document->principals, $this->principals) !== [];
        }

        return in_array($document->visibility, $this->visibilities, true);
    }

    /**
     * The Elasticsearch clause: a visibility it may read, or a principal it
     * holds on a restricted document.
     *
     * @return array<string, mixed>
     */
    public function clause(): array
    {
        if ($this->unscoped) {
            return ['match_all' => (object) []];
        }

        $should = [];
        $visibilities = array_map(fn (DocumentVisibility $visibility): string => $visibility->value, array_filter(
            $this->visibilities,
            fn (DocumentVisibility $visibility): bool => $visibility !== DocumentVisibility::Restricted,
        ));

        if ($visibilities !== []) {
            $should[] = ['terms' => ['visibility' => array_values($visibilities)]];
        }

        if ($this->principals !== []) {
            $should[] = ['bool' => ['filter' => [
                ['term' => ['visibility' => DocumentVisibility::Restricted->value]],
                ['terms' => ['principals' => $this->principals]],
            ]]];
        }

        if ($should === []) {
            return ['bool' => ['must_not' => [['match_all' => (object) []]]]];
        }

        return ['bool' => ['should' => $should, 'minimum_should_match' => 1]];
    }
}
