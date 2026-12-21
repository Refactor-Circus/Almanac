---
name: almanac-development
description: >
  Configure and apply the Almanac package (document library, hybrid search and RAG retrieval on Elasticsearch) in Laravel applications.
license: MIT
metadata:
  author: Jay Fletcher
---

# Almanac

Use this skill when a Laravel application needs to register documents, search them, or retrieve grounded passages for an LLM with the Almanac package.

## Primary Goal

- apply the `refactor-circus/almanac` package's public API in the smallest correct way

## Workflow

### 1. Inspect the Laravel app context

- confirm `refactor-circus/almanac` is installed and the migrations of Keen, Impex, Cortex, Tarmac and Almanac are published (`vendor:publish --tag=...-migrations`) and run
- check `config/almanac.php`: `collections`, `owners`, `taxonomies`, `index.inference.semantic.id` (`ALMANAC_INFERENCE_ID`, required; there is no default endpoint), `index.alias`, `search.guests` (off) and `schedule.enabled` (off: the package lands dormant)
- check the cluster with `php artisan almanac:doctor` (Elasticsearch 9.1+, the inference endpoints answer, the alias agrees with the database)
- check that Impex's sweep (`impex:tick`) is scheduled, and raise `tarmac.limits.poll_attempts` for long documents

### 2. Apply the package's public API

```php
use RefactorCircus\Almanac\Domains\Document\Actions\RegisterDocumentAction;
use RefactorCircus\Almanac\Domains\Document\Data\RegisterDocumentData;
use RefactorCircus\Almanac\Domains\Search\Actions\RetrievePassagesAction;
use RefactorCircus\Almanac\Domains\Search\Data\RetrievePassagesData;

$document = app(RegisterDocumentAction::class)->execute(RegisterDocumentData::from([
    'collection' => 'manuals',
    'slug' => 'door-closer-install',
    'title' => 'Door closer installation',
    'source_type' => 'disk',          // url, disk, tarmac or inline
    'source_disk' => 's3',
    'source_path' => 'manuals/door-closer.pdf',
    'owners' => [['type' => 'manufacturer', 'key' => 'acme']],
    'terms' => ['type' => ['manual']],
    'visibility' => 'public',         // public, internal or restricted (+ principals)
]));

$passages = app(RetrievePassagesAction::class)->execute(
    RetrievePassagesData::from(['query' => 'how far from the hinge is the closer mounted?', 'top_k' => 8]),
    $request->user(),
);
```

- Registering creates a `pending` version only when the content changed; `almanac:ingest` (scheduled, or run through Impex) parses through Tarmac, chunks, embeds and writes it.
- Cite passages by their `citation`; never cite a document that was not retrieved.
- Restrict access with `visibility` and `principals`, never by filtering results afterwards: the access scope is a pre-filter inside every retriever.
- A mapping, analyzer, inference endpoint, owner type, taxonomy or chunker change needs a new generation: `almanac:index:create`, `almanac:index:backfill`, `almanac:eval`, `almanac:index:point`.

### 3. Test without a cluster

```php
use RefactorCircus\Almanac\Facades\Almanac;
use RefactorCircus\Almanac\Testing\FakeSearchClient;

$search = Almanac::fakeSearchClient();
$search->respondWith(FakeSearchClient::response([...hits]));
Almanac::fakeParser(['# Install', 'Mount the closer on the push side.']);
```

## Rules, References, and Templates

Read before executing:

- the package README, for collections and access, the retrieval modes, the MCP tools, the index lifecycle runbook and evaluation

## Examples

- a manufacturer document library searched by people with facets, and by an agent through `retrieve-passages-tool`
- a directory collection of Markdown runbooks under `disk`/`prefix`, re-indexed by `almanac:index-directories`

## Anti-patterns

- do not call Elasticsearch directly for Almanac's index; go through the actions (or `Index\Contracts\SearchClient`)
- do not write `document_chunks` or index documents around the ingest actions
- do not turn on `search.guests` while internal documents are marked `public`
- do not register `Almanac::dromedarySource()` for collections with restricted documents unless the read key is restricted
- do not point the alias with `--force` to skip a regression the eval gate found
