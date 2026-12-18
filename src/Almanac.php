<?php

declare(strict_types=1);

namespace RefactorCircus\Almanac;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection as Models;
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Index\Actions\ListGenerationsAction;
use RefactorCircus\Almanac\Domains\Index\Contracts\SearchClient;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Ingest\Flows\IngestDocumentsFlow;
use RefactorCircus\Almanac\Domains\Library\Services\Library;
use RefactorCircus\Almanac\Domains\Library\Support\Collection;
use RefactorCircus\Almanac\Domains\Library\Support\DromedarySource;
use RefactorCircus\Almanac\Domains\Search\Actions\ReadDocumentAction;
use RefactorCircus\Almanac\Domains\Search\Actions\RetrievePassagesAction;
use RefactorCircus\Almanac\Domains\Search\Actions\SearchDocumentsAction;
use RefactorCircus\Almanac\Domains\Search\Data\ReadDocumentData;
use RefactorCircus\Almanac\Domains\Search\Data\RetrievePassagesData;
use RefactorCircus\Almanac\Domains\Search\Data\SearchDocumentsData;
use RefactorCircus\Almanac\Domains\Search\Support\ReadDocumentResult;
use RefactorCircus\Almanac\Domains\Search\Support\RetrievePassagesResult;
use RefactorCircus\Almanac\Domains\Search\Support\SearchDocumentsResult;
use RefactorCircus\Almanac\Testing\FakeSearchClient;
use RefactorCircus\Impex\Domains\Run\Models\RunModel;
use RefactorCircus\Impex\Impex;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel as TarmacDocument;
use RefactorCircus\Tarmac\Domains\Parse\Support\ParsedDocument;
use RefactorCircus\Tarmac\Domains\Parse\Testing\FakeParser;
use RefactorCircus\Tarmac\Facades\Tarmac;

/**
 * Almanac's entry point. Thin: every method delegates to an action or a
 * service, which work without it.
 */
final class Almanac
{
    /**
     * Register a document, or update the one with the same external id (or
     * slug). An array is validated first.
     *
     * @param  array<string, mixed>|RegisterDocumentData  $data
     */
    public function register(array|RegisterDocumentData $data): DocumentModel
    {
        /** @var DocumentModel */
        return app(RegisterDocumentAction::class)->execute($data instanceof RegisterDocumentData ? $data : RegisterDocumentData::from($data));
    }

    /**
     * Start an `almanac:ingest` run on the queue: every document changed
     * since `since` (or the stored window), or just the named slugs.
     *
     * @param  list<string>|null  $documents
     */
    public function ingest(?string $since = null, ?array $documents = null, bool $reparse = false, bool $rechunk = false): RunModel
    {
        return app(Impex::class)->run(IngestDocumentsFlow::SLUG, ['since' => $since, 'documents' => $documents, 'reparse' => $reparse, 'rechunk' => $rechunk]);
    }

    /**
     * Ranked documents with their best passages and facets (AC 45), as the
     * actor may read them; a null actor is a guest.
     *
     * @param  array<string, mixed>|SearchDocumentsData  $data
     */
    public function search(array|SearchDocumentsData $data, ?Authenticatable $actor = null): SearchDocumentsResult
    {
        /** @var SearchDocumentsResult */
        return app(SearchDocumentsAction::class)->execute($data instanceof SearchDocumentsData ? $data : SearchDocumentsData::from($data), $actor);
    }

    /**
     * Passages to answer a question, with citations, under a token budget
     * (AC 53), as the actor may read them; a null actor is a guest.
     *
     * @param  array<string, mixed>|RetrievePassagesData  $data
     */
    public function retrieve(array|RetrievePassagesData $data, ?Authenticatable $actor = null): RetrievePassagesResult
    {
        /** @var RetrievePassagesResult */
        return app(RetrievePassagesAction::class)->execute($data instanceof RetrievePassagesData ? $data : RetrievePassagesData::from($data), $actor);
    }

    /**
     * A chunk with its neighbours, a page or a section (AC 54), as the actor
     * may read it; a null actor is a guest.
     *
     * @param  array<string, mixed>|ReadDocumentData  $data
     */
    public function read(array|ReadDocumentData $data, ?Authenticatable $actor = null): ReadDocumentResult
    {
        /** @var ReadDocumentResult */
        return app(ReadDocumentAction::class)->execute($data instanceof ReadDocumentData ? $data : ReadDocumentData::from($data), $actor);
    }

    /**
     * A configured collection, or the default one when none is named.
     */
    public function collection(?string $key = null): Collection
    {
        return app(Library::class)->collection($key);
    }

    /**
     * Every index generation, newest first.
     *
     * @return Models<int, IndexGenerationModel>
     */
    public function generations(): Models
    {
        /** @var Models<int, IndexGenerationModel> */
        return app(ListGenerationsAction::class)->execute();
    }

    /**
     * A Dromedary source config for the index (AC 86). Refused unless every
     * collection is public-only, or the host has restricted the read key to
     * public documents and says so with `assumeRestrictedKey`.
     *
     * @return array{driver: string, connection: string, label: string, only: list<string>, hidden_columns: list<string>, share_rows: bool, notes: string}
     */
    public function dromedarySource(string $label = 'Documents', bool $assumeRestrictedKey = false): array
    {
        return app(DromedarySource::class)->config($label, $assumeRestrictedKey);
    }

    /**
     * Parse every document as the scripted one for the rest of the test,
     * through Tarmac's fake parser: no LandingAI call.
     *
     * @param  ParsedDocument|(Closure(TarmacDocument): ParsedDocument)|list<string>  $parsed
     */
    public function fakeParser(ParsedDocument|Closure|array $parsed = ['Fake document.'], int $polls = 0): FakeParser
    {
        return Tarmac::fakeParser($parsed, $polls);
    }

    /**
     * Swap the SearchClient for an in-memory fake that records every
     * request; nothing reaches a cluster.
     */
    public function fakeSearchClient(): FakeSearchClient
    {
        $fake = new FakeSearchClient;

        app()->instance(SearchClient::class, $fake);

        return $fake;
    }
}
