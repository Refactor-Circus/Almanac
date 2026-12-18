<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac\Support\Concerns;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Almanac\Domains\Document\Exceptions\DocumentNotFoundException;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Library\Exceptions\UnknownCollectionException;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;

/**
 * The lookups Almanac's HTTP and MCP requests share. A document is named by
 * its uuid, or by its slug within a collection (the default one when none
 * is named); one the caller may not read answers as not found, never as
 * forbidden, so its existence does not leak (AC 65).
 */
trait FindsLibraryRecords
{
    /**
     * The caller: the signed-in user, or null for a guest.
     */
    abstract protected function reader(): ?Authenticatable;

    /**
     * @param  Model|class-string<Model>  $subject
     * @param  array<int, mixed>  $arguments
     */
    abstract protected function allows(string $ability, Model|string $subject, array $arguments = []): bool;

    /**
     * Whether the caller may search and read the library: a guest while
     * `search.guests` is on, a signed-in caller allowed to list documents.
     * What each of them reads is the access scope's to decide.
     */
    protected function mayRead(): bool
    {
        if ($this->reader() === null) {
            return config('almanac.search.guests') === true;
        }

        return $this->allows('viewAny', DocumentModel::class);
    }

    /**
     * A document the caller may read.
     */
    protected function documentNamed(mixed $id, mixed $collection = null, bool $withTrashed = false): DocumentModel
    {
        $document = $this->documentRecord($id, $collection, $withTrashed);

        if (! $this->allows('view', $document)) {
            throw DocumentNotFoundException::named(is_string($id) ? $id : '');
        }

        return $document;
    }

    /**
     * A document by uuid or slug, whoever may read it; a deleted one only
     * when asked for.
     */
    protected function documentRecord(mixed $id, mixed $collection = null, bool $withTrashed = false): DocumentModel
    {
        $id = is_string($id) ? $id : '';
        $collection = is_string($collection) && $collection !== '' ? $collection : app(Library::class)->defaultCollection();
        $query = fn (): Builder => DocumentModel::query()->with(['owners', 'terms'])->when($withTrashed, fn (Builder $query): Builder => $query->withTrashed());
        $document = $query()->where('uuid', $id)->first()
            ?? $query()->where('collection', (string) $collection)->where('slug', $id)->first();

        if ($document === null) {
            throw DocumentNotFoundException::named($id);
        }

        return $document;
    }

    /**
     * A configured collection.
     */
    protected function collectionNamed(mixed $key): Collection
    {
        $library = app(Library::class);
        $collection = is_string($key) ? $library->find($key) : null;

        if ($collection === null) {
            throw UnknownCollectionException::named(is_string($key) ? $key : '', array_keys($library->collections()));
        }

        return $collection;
    }

    /**
     * A generation by uuid or concrete index name.
     */
    protected function generationNamed(mixed $id): IndexGenerationModel
    {
        $id = is_string($id) ? $id : '';

        return IndexGenerationModel::query()->where('uuid', $id)->orWhere('name', $id)->firstOrFail();
    }

    /**
     * An eval set by its slug.
     */
    protected function evalSetNamed(mixed $slug): EvalSetModel
    {
        return EvalSetModel::query()->where('slug', is_string($slug) ? $slug : '')->firstOrFail();
    }
}
