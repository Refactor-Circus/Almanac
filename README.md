<div align="center">
    <h1>Almanac</h1>
</div>

A document library with hybrid search and retrieval-augmented generation (RAG) for the Refactor Circus suite. A Laravel app registers documents (PDFs, Markdown, Office files Tarmac can parse); Almanac parses them through [Tarmac](https://github.com/Refactor-Circus/Tarmac), cuts them into structure-aware chunks, embeds and indexes them in Elasticsearch, and answers three kinds of caller:

- **People** browsing and searching a library: ranked documents with facets, highlights and page links.
- **LLM agents** gathering evidence: grounded passages with stable ids and citations down to the page and the parsed block, under a token budget.
- **Operators** running the index: generations, a gated alias swap and an offline evaluation harness with standard IR metrics.

Retrieval is hybrid: lexical (BM25) and semantic retrieval fused with reciprocal rank fusion through the Elasticsearch retrievers API, with optional cross-encoder reranking. Access control is a pre-filter on every retrieval path. Ingest runs as [Impex](https://github.com/Refactor-Circus/Impex) flows, writes are recorded by [Keen](https://github.com/Refactor-Circus/Keen), and everything is served as a JSON API and as MCP tools.

## Contents

- [Installation](#installation)
- [Collections, owners and access](#collections-owners-and-access)
- [Registering and ingesting](#registering-and-ingesting)
- [Searching and retrieving](#searching-and-retrieving)
- [HTTP API](#http-api)
- [MCP](#mcp)
- [TypeScript client](#typescript-client)
- [Atrium module](#atrium-module)
- [Index lifecycle](#index-lifecycle)
- [Evaluation](#evaluation)
- [Deletion, retention and erasure](#deletion-retention-and-erasure)
- [Integrations](#integrations)
- [Permissions](#permissions)
- [Testing your app](#testing-your-app)
- [Not built yet](#not-built-yet)
- [What is not verified](#what-is-not-verified)

## Installation

```bash
composer require refactor-circus/almanac
php artisan vendor:publish --tag=almanac-config
php artisan vendor:publish --tag=keen-migrations
php artisan vendor:publish --tag=impex-migrations
php artisan vendor:publish --tag=cortex-migrations
php artisan vendor:publish --tag=tarmac-migrations
php artisan vendor:publish --tag=almanac-migrations
php artisan migrate
```

No package loads its migrations itself: publish each into your app and `migrate` runs them with your own. Skip a tag your app has already published. Almanac requires Keystone, Keen, Impex, Tarmac and Stretch. The API signs in with Passport by default (`almanac.routes.middleware` is `['api', 'auth:api']`). Impex's sweep (`impex:tick`, every minute) must be on the schedule: an index run that waits for a parse sleeps, and the sweep wakes it.

### Cluster requirements

Elasticsearch **9.1 or later**, with these features (each is checked by `php artisan almanac:doctor`):

- the `rrf` retriever with `filter`, and `collapse` with `inner_hits` under a retriever;
- `semantic_text` with `chunking_settings: {strategy: none}` (Almanac already chunked, so what is embedded is exactly what is cited);
- weighted `rrf` (`search.rrf.weights`) needs 9.2;
- an inference endpoint for embeddings, named in config. There is no default: an unnamed `semantic_text` field resolves to a cluster default that changes between versions, so Almanac refuses to build an index without one;
- for reranking, a `rerank` inference endpoint (a cross-encoder) and the `text_similarity_reranker` retriever;
- for synonyms, the synonyms API.

```dotenv
STRETCH_HOST=https://my-deployment.es.example.com:443
ALMANAC_INFERENCE_ID=my-elser-endpoint
ALMANAC_DEFAULT_COLLECTION=manuals
```

`almanac:doctor` reads the cluster version, asks every configured inference endpoint to answer one request, and checks that the alias, the generations and their mapping hashes agree with the database. It writes nothing and exits non-zero when a check fails.

### Tarmac and long documents

Each document is parsed by Tarmac, so each parse costs what the parser charges per page (`landing-ai` bills by page; `vision` by model tokens). An index run waits for its parse up to `almanac.ingest.parse_wait` (24 hours). Tarmac polls an asynchronous parser every `tarmac.limits.poll_seconds` (10) up to `tarmac.limits.poll_attempts` (90) times, about 15 minutes. **Raise `tarmac.limits.poll_attempts` for libraries with long documents**: a 300-page manual on LandingAI's asynchronous API can take longer than 15 minutes, and Tarmac fails the parse when it runs out of attempts.

## Collections, owners and access

Collections are defined in `config/almanac.php`, never in the database: nothing in the API can add one. Every collection lives in one index family behind the alias `almanac.index.alias`, filtered by its key.

```php
'owners' => [
    'manufacturer' => ['resolver' => 'config', 'field' => 'manufacturer', 'mode' => 'filter', 'label' => 'Manufacturer'],
    'product_line' => ['resolver' => 'model', 'model' => App\Models\ProductLine::class, 'key_column' => 'code', 'mode' => 'boost'],
],
'taxonomies' => [
    'type' => ['field' => 'type', 'mode' => 'filter', 'label' => 'Type'],
],
'collections' => [
    'manuals' => [
        'kind' => 'documents',
        'label' => 'Manuals',
        'languages' => ['en'],
        'owner_types' => ['manufacturer', 'product_line'],
        'taxonomies' => ['type'],
        'publishable_types' => ['manual', 'datasheet'],
        'visibility_default' => 'public',
        'allow_visibilities' => ['public', 'internal', 'restricted'],
        'fetch' => ['allowed_hosts' => ['docs.example.com']],
    ],
],
```

- **Owners** are typed references to your records (a manufacturer, a product line), stored as `(type, key, label)` and never as morphs. A resolver turns a key into a label: `config` (the key is the label), `model` (an Eloquent model, a key column and a label attribute) or your own class implementing `Document\Contracts\OwnerResolver`, which may also return ancestor owners. A `filter` owner type restricts results; a `boost` owner type only adds score, for owner data that may be incomplete.
- **Taxonomies** are free terms (a document type, a topic). Adding or removing an owner type or a taxonomy changes the index mapping, so it needs a new generation.
- **Publication** is decided by `Library\Contracts\PublicationRule`. The default publishes a document that is `published`, in effect (`effective_at`), not expired (`expires_at`), of an allowed `type` and MIME type. Bind your own rule to change it.

### Visibility and principals

Every document has a visibility:

| Visibility | Who reads it |
| --- | --- |
| `public` | Everyone allowed to search, and guests when `search.guests` is on. |
| `internal` | Holders of `almanac.documents.view-internal`. |
| `restricted` | Callers holding one of the document's `principals`. |

Principals are opaque access tokens. The default `PrincipalResolver` gives a user `user:{morph}:{key}` and, when the user model has `getRoleNames()`, `role:{name}` for each role. Bind your own resolver to add teams or tenants. The access scope (`Search\Contracts\AccessScope`, `almanac.access.scope`) turns the caller into a filter that goes **inside** every retriever, so it pre-filters both the lexical and the semantic candidates: facets, listings, reads, collection tools and eval runs are all scoped by the same filter. Nothing that restricts access is a `post_filter`.

**Guests.** `search.guests` (off by default) lets unauthenticated callers use the search, retrieve and read routes and tools with the `public` scope. Everything `public` in the index is then world-readable, anonymous agents included. The default route middleware still requires `auth:api`; with guests on, the search, retrieve and read routes are registered without it. Guest MCP access needs a route your app registers without authentication.

**Per-audience keys (optional).** `php artisan almanac:index:api-key {public|internal} {--principal=*}` prints a create-API-key body whose role descriptor applies the same access clause as document-level security. A host that gives each audience its own read key then has the cluster enforce access too.

## Registering and ingesting

Registering records a document; ingesting parses, chunks and indexes it. A registered document is `published` unless you say otherwise, so it becomes searchable on its next ingest. Register it as `draft` to keep it out.

```php
use RefactorCircus\Almanac\Facades\Almanac;

Almanac::register([
    'collection' => 'manuals',
    'slug' => 'door-closer-install',
    'title' => 'Door closer installation',
    'source_type' => 'disk',            // disk, url, tarmac or inline
    'source_disk' => 's3',
    'source_path' => 'manuals/closer.pdf',
    'visibility' => 'public',           // public, internal or restricted
    'owners' => [['type' => 'manufacturer', 'key' => 'acme']],
    'terms' => ['type' => ['manual']],
]);

Almanac::ingest(documents: ['door-closer-install']);   // an Impex run, on the queue
```

Registering again with the same `external_id` (or slug) updates the document. Its version key is the file's `sha256` when Almanac can read the file, otherwise `source_updated_at`. Ingest re-parses and re-chunks only when that key changes, or with `--reparse` / `--rechunk`.

Every ingest step is an Impex flow, so runs are tracked, retried and resumable:

| Flow | What it does |
| --- | --- |
| `almanac:sync` | Pulls each configured `sources` entry into documents. |
| `almanac:ingest` | Reconciles every document changed since the last run (`--initial` for all). It parses through Tarmac, chunks, and writes to every write target in one batch. |
| `almanac:index-document` | One document's parse-and-write. It waits for Tarmac's settled signal (`ingest.parse_wait` seconds). |
| `almanac:index-directories` | Directory collections: registers and indexes every Markdown file under `disk`/`prefix`, and removes documents whose file is gone. |
| `almanac:sweep` | Withdraws expired documents and retries failed versions. |
| `almanac:prune` | Force-deletes trashed documents and drops superseded versions past retention. |
| `almanac:index:backfill` | Copies chunks into a `building` generation without re-embedding where the pipeline allows. |

Turn `schedule.enabled` on to have sync, ingest, sweep and prune scheduled.

Chunks follow the parsed structure: headings start sections, and Tarmac's Markdown `#` marks give the heading levels. Tables and figures stay whole. Text is packed to `chunking.target_tokens` and never passes `chunking.max_tokens`. Tarmac parses long PDFs in the background; raise its poll settings (see [Tarmac and long documents](#tarmac-and-long-documents)) before ingesting large manuals.

## Searching and retrieving

```php
$results = Almanac::search(['query' => 'closer arm', 'collection' => 'manuals', 'filters' => ['manufacturer' => ['acme']]], $user);
$evidence = Almanac::retrieve(['query' => 'How far apart are the mounting holes?', 'token_budget' => 2000], $user);
$passage = Almanac::read(['chunk' => $evidence->passages[0]->id, 'before' => 1, 'after' => 1], $user);
```

- **Search** returns ranked documents, one per document, with their best passages, highlights, page links and facets. You can page it, filter it by owner, term and date, boost by owner, and pick the mode: `hybrid` (the default), `lexical` or `semantic`. Quoted phrases must match.
- **Retrieve** returns passages for an agent: `top_k` of them, at most `max_per_document` from each document, under `token_budget`. Each passage carries a stable id and a citation down to the page and the parsed block. With `expand` it adds neighbouring chunks or the whole section. Results are deterministic, and no model is called.
- **Read** returns a chunk with its neighbours, a whole page, or a section by heading path.

A `null` actor is a guest. A document the caller may not read is never returned, counted in facets or reported as existing: access is a filter inside every Elasticsearch query, never a post-filter. The read events carry a `search_id` that ties a read back to the search that found it.

Reranking (`search.rerank`) is off by default. When it is on and the reranker fails, the search runs once more without it.

## HTTP API

Routes live under `routes.prefix` (`api/almanac`), named `almanac.*`, behind `routes.middleware` (`api`, `auth:api`). Every route checks the caller's abilities (see [Permissions](#permissions)). A document the caller may not read answers 404, never 403.

| Method and path | Does |
| --- | --- |
| `GET collections`, `GET collections/{collection}/filters` | Collections, and the filter values a caller can see. |
| `GET documents`, `POST documents`, `GET/PATCH/DELETE documents/{document}` | List, register, show, update, delete. |
| `POST documents/{document}/withdraw`, `POST documents/{document}/ingest`, `DELETE documents/{document}/purge` | Withdraw; ingest now (202, with its outcome); purge (erasure). |
| `GET documents/{document}/versions`, `GET documents/{document}/chunks`, `GET documents/{document}/pages/{page}` | Versions, chunks, one page. |
| `POST search`, `POST retrieve`, `GET chunks/{chunk}` | Search, retrieve, read. |
| `GET/POST generations`, `POST generations/compare`, `POST generations/{generation}/point`, `POST generations/{generation}/retire` | The index lifecycle. |
| `GET/POST evals`, `POST evals/{set}/runs`, `GET evals/{set}/runs`, `PUT evals/{set}/judgments` | Eval sets, runs and judgments. |
| `GET history` | Almanac's Keen history, while `keen.history.routes` is on. |

With `search.guests` on, search, retrieve, `chunks/{chunk}`, document pages and the two collection routes are registered without `auth:api`. `openapi.json` describes every route, and [`@refactor-circus/almanac-client`](#typescript-client) is generated from it.

## MCP

`AlmanacServer` is served at `mcp.web.route` (`mcp/almanac`, behind `auth:api`), and over stdio as `php artisan mcp:start almanac` while `APP_ENV` is `local`.

| Tool | Kind |
| --- | --- |
| `retrieve-passages-tool`, `search-documents-tool`, `read-document-tool` | Read. Each returns a one-line summary, structured content and a `resource_link` per cited page. |
| `list-filter-values-tool`, `list-collections-tool`, `show-document-tool`, `list-documents-tool`, `list-eval-runs-tool` | Read. |
| `register-document-tool`, `ingest-document-tool` | Write, idempotent. |
| `withdraw-document-tool`, `delete-document-tool` | Write, destructive. |
| `list-almanac-history-tool` | Read: Almanac's Keen history, while `keen.history.mcp` is on and Almanac audits. |

Pages and chunks are resources (`almanac://{collection}/{slug}/pages/{page}`, `almanac://{collection}/{slug}/chunks/{chunk}`), read through the same access checks. Results stay under `mcp.max_output_bytes` (48 KiB): passages are dropped from the end and the summary says how many. A collection with a `tool` entry also gets its own read-only search or retrieve tool, fixed to that collection.

Bad input comes back as a tool error (`isError`), not as a protocol error. A search on a filter value that matches nothing suggests listing the filter values first.

## TypeScript client

`client/` is `@refactor-circus/almanac-client`, a typed fetch client over `openapi-fetch`, generated from `openapi.json`:

```ts
import { createAlmanacClient } from '@refactor-circus/almanac-client';

const almanac = createAlmanacClient({ baseUrl: '/api/almanac', credentials: 'include' });
const { data } = await almanac.POST('/retrieve', { body: { query: 'adjust the backcheck' } });
```

`composer client:generate` exports `openapi.json`, regenerates and builds the client, and stamps `client/openapi.sha256`; `composer test` fails while either is stale.

## Atrium module

The package ships an [Atrium](https://github.com/Refactor-Circus/Atrium) module, built into `dist/atrium` and declared in `extra.atrium` (key `almanac`), under the "Knowledge" navigation group:

- **Library** (`/almanac/library`): collections and their documents, filtered by collection, status and text.
- **Document** (`/almanac/documents/{document}`): metadata, versions with their failures, chunks per version with section path and pages, and ingest now (parse again or re-chunk).
- **Search playground** (`/almanac/search`): search documents or retrieve passages, by mode, rerank and collection, with the collection's filters and boosts; results show passages and their citations.
- **Evals** (`/almanac/evals`): eval sets and their runs with metrics.
- **Index generations** (`/almanac/generations`): generations, point a building one (optionally past the eval gate), compare two.

Widgets: library overview, live index generation and latest eval run. ⌘K searches documents. Registering, editing, deleting and purging documents, judging and creating or retiring generations stay on the API, MCP and console. Rebuild with `pnpm install && pnpm build` in `atrium/`.

## Index lifecycle

An index generation is one concrete index (`{alias}-{YmdHi}`) behind the alias. Writes go to the live generation and to every `building` one, so a new generation fills while the old one serves.

```bash
php artisan almanac:index:create --point     # first install: create and point at once
php artisan almanac:ingest --initial         # (through Impex) fill it
```

To change the mapping, an analyzer, the inference endpoint, the owner types, the taxonomies or the chunker:

```bash
php artisan almanac:index:create --note="e5 embeddings"           # a building generation
php artisan almanac:index:backfill almanac-202612181400           # fill it from stored chunks, no re-parse
php artisan almanac:eval hardware --index=almanac-202612181400    # evaluate it
php artisan almanac:eval hardware --index=almanac                 # and the live one, if it has no run yet
php artisan almanac:index:compare almanac almanac-202612181400    # sample documents in both
php artisan almanac:index:point almanac-202612181400              # swap the alias, behind the eval gate
php artisan almanac:index:retire almanac-202612171000 --delete    # later
```

- **Pipeline drift.** Each generation records the hash of its mapping, analyzers, inference endpoints and chunker settings. The writer refuses to write to a generation whose hash differs from config ("Create a new generation, backfill it, evaluate it and point the alias"), so a pipeline change always means a new generation.
- **The eval gate.** With `lifecycle.require_eval` on (the default), `almanac:index:point` refuses unless the target has a run of every eval set whose primary metric is at least the live generation's latest run minus `lifecycle.tolerance`, and at most `lifecycle.max_regressed_queries` queries fell. With nothing live, `--baseline={run}` names a run to beat (an imported external run, for example); with neither, the first point is allowed and logged. `--force` overrides, with a logged warning and a Keen record.
- **Aliases only.** If `almanac.index.alias` names an existing concrete index, pointing is refused: choose a new alias name, create a generation under it, and point readers at the new alias.
- **Compare.** `almanac:index:compare {from} {to}` samples documents (`--sample`, `--seed`) and reports each as `match`, `content-differs`, `chunk-count-differs`, `missing`, `missing-unpublished` or `extra`. It accepts any index or alias and `--key-field=slug`, so a foreign index can be compared; `--coverage-only` reports only missing and extra documents, for indexes whose unit differs.
- **Synonyms.** A collection's `synonyms` names a synonym set applied at search time through an updateable `synonym_graph` filter. `php artisan almanac:synonyms:put {set} {file}` loads one rule per line; edits apply without a reindex.

## Evaluation

An eval set is a list of queries with graded judgments (0 not relevant to 3 perfect), at document level (targets are slugs) or chunk level (targets are chunk keys).

```bash
php artisan almanac:eval:import hardware queries.jsonl
php artisan almanac:eval:import hardware topics.tsv --format=trec --qrels=qrels.txt
php artisan almanac:eval hardware --index=almanac --mode=lexical
php artisan almanac:eval hardware --compare={run uuid}
php artisan almanac:eval:runs hardware
php artisan almanac:eval:export-run {run uuid} > run.txt     # check with trec_eval or ir_measures
php artisan almanac:eval:import-run hardware bm25.run --label=bm25
```

- **Formats.** JSONL is one query per line: `{"id": "q1", "query": "...", "kind": "how-to", "filters": {...}, "boosts": {...}, "judgments": {"install-guide": 3}}`. TREC is a topics TSV (`id<TAB>query`) and a qrels file (`query_id 0 target grade`). Re-importing replaces the queries and imported judgments and keeps human ones.
- **Metrics.** Graded nDCG@k (gain `2^grade - 1`, discount `log2(rank + 1)`, the ideal ranking from every judgment of the query), Recall@k (relevant is grade at least `eval.relevant_grade`), MRR@k, Hit@k, Judged@k (the share of the top k that has a judgment: a low value means the set needs judging before its numbers are trusted) and latency p50/p95, overall and per `kind`. nDCG, MRR and Hit default to k = 10; Recall to the rank window, because it measures what a reranker can reach. A set's `primary_metric` (default `ndcg@10`) decides the gate.
- **Comparing runs.** `--compare` prints per-query deltas, the counts of improved and regressed queries and a paired randomisation test p-value (10,000 permutations, seeded). The p-value is reported, never gated on. Sets under 30 queries get a warning that the comparison has little power.
- **Judging.** `PUT evals/{set}/judgments` records human grades; a human grade replaces an imported one. `source: model` judgments are left out of the metrics unless `eval.gate_on_model_judgments` is on.
- Runs replay as a guest with access scoping on, so a restricted document is never judged as leaked. `--unscoped` (needs `almanac.evals.run` and `view-internal`) runs without it.

## Deletion, retention and erasure

- **Withdraw** (`POST documents/{document}/withdraw`) and **delete** (soft) remove the document's chunks from every write target at once; the next ingest reconciles anything missed.
- **Prune** (`almanac:prune`, scheduled) deletes trashed documents after `retention.trashed_days` (30) with their versions and chunks, and versions superseded longer than `retention.superseded_days` (30).
- **Purge** (`DELETE documents/{document}/purge`, `almanac.documents.purge`) erases at once: the index entries in every generation, live, building and retired; the chunks, versions, owners and terms; the row; and the Tarmac document and its parses when asked. Eval judgments keep only the slug. Keen records the purge with ids, never content.
- **Personal data.** A collection with `redact: true` passes every chunk through the bound `Ingest\Contracts\Redactor` before it is stored or indexed; boot fails while only the null redactor is bound. Query text is never written to application logs. The search, retrieve and read events carry the query only while `search.events.include_query` is on (the default): queries can hold personal data, and they go wherever your listeners (Spotlight, for one) send them.

## Integrations

- **Keen** records register, update, withdraw, delete, purge, ingest, page imports, generation create, point (forced points marked) and retire, eval imports, runs and judgments, through their action events. Searches, retrievals and reads are not recorded. Almanac serves its history itself: `GET history` while `keen.history.routes` is on (`ALMANAC_KEEN_HISTORY_ROUTES`) and `list-almanac-history-tool` while `keen.history.mcp` is on (`ALMANAC_KEEN_HISTORY_MCP`); both are on by default, and the host's `keen.history.enabled` switches every package's history off. The whole history needs `almanac.audit.view`, one record's history that record's `view` policy; guests are always refused. `ALMANAC_AUDIT_ENABLED=false` records nothing.
- **Cortex** reads the `cortex` section from Keystone's package registry and offers Almanac's MCP tools to its agents as `almanac__{tool}`.
- **Spotlight** (no dependency) can track the read events by name in your Spotlight config: `DocumentsSearchedActionEvent`, `PassagesRetrievedActionEvent` and `DocumentReadActionEvent`. They carry a `search_id`, so zero-result rate, reformulation rate and read-through (a retrieval followed by a read of one of its results) can be computed from them. Spotlight never tracks guests.

### Dromedary

```php
'sources' => [
    'library' => Almanac::dromedarySource('Library'),
],
```

`Almanac::dromedarySource()` returns a Dromedary source for the alias: one row per chunk, with the embeddings, principals and block boxes hidden, and notes that point meaning-based questions at `retrieve-passages-tool`. **Dromedary reads the index without Almanac's access scope.** The helper therefore refuses unless every collection is public-only. If your collections hold internal or restricted documents, give the read connection an API key whose role descriptor only reads `visibility: public` documents (`php artisan almanac:index:api-key public` prints the request body), then pass `assumeRestrictedKey: true`.

## Permissions

| Ability | Lets you | Built-in roles |
| --- | --- | --- |
| `almanac.documents.search` | Search, retrieve and read public documents. | admin, member |
| `almanac.documents.view-internal` | Also read internal documents. | admin |
| `almanac.documents.manage` | Register, change, ingest, withdraw and delete documents. | admin |
| `almanac.documents.purge` | Erase documents. | admin |
| `almanac.indexes.manage` | Create, backfill, compare, point and retire generations. | admin |
| `almanac.evals.run` | Import eval sets, run and compare evals. | admin |
| `almanac.evals.judge` | Record judgments. | admin |
| `almanac.audit.view` | Read Almanac's whole history. | admin |

Restricted documents are read by principal, whatever the caller's abilities.

## Features

Each of these can be turned on and off. With [Laravel Pennant](https://laravel.com/docs/pennant) installed the flag decides, for everyone or for one user, and the config switch is only its starting value: once Pennant has stored a flag, change the flag and not the config. Without Pennant the config switch decides.

| Flag | Config switch in `config/almanac.php` | Default | What it covers |
|---|---|---|---|
| `almanac.api` | `routes.enabled` | on | The JSON API |
| `almanac.mcp` | `mcp.web.enabled` | on | The web MCP server |
| `almanac.history.api` | `keen.history.routes` | on | The route that lists this package's history, served through Keen |
| `almanac.history.mcp` | `keen.history.mcp` | on | The history tool on the MCP server |
| `almanac.cortex` | `cortex.enabled` | on | Offering the MCP server and its tools to agents, with Cortex installed. One value for everyone |
| `almanac.rerank` | `search.rerank.enabled` | off | Reranking search results with an inference endpoint |
| `almanac.keen` | `audit.enabled` | on | Keen recording this package's changes, and serving their history. One value for everyone |
| `almanac.spotlight` | `spotlight.enabled` | on | Tracking this package's events with Spotlight, when it is installed |

`Feature::for(null)->activate('almanac.api')` sets a flag for everyone, and `Feature::for($user)->activate(...)` for one user. Pennant's own `database` store keeps what it has already given each user, so there also call `Feature::activateForEveryone('almanac.api')`. With Pennant every route is registered and answers 404 while its flag is off. A flag says whether a feature exists; permissions still decide who may use it.

## Failed actions and analytics

Every action that fires an event when it starts and when it finishes also fires one when it fails: `...FailedActionEvent`, named after the starting event. It carries the exception first, then what the starting event carried, and the exception still reaches the caller. Failed events fire at once, not after a commit, since the action's own work was rolled back.

```php
use RefactorCircus\Almanac\Domains\Document\Events\DocumentRegisteringFailedActionEvent;

Event::listen(function (DocumentRegisteringFailedActionEvent $event): void {
    report_to_ops($event->exception);
});
```

An exception often cannot be serialized, so in a queued listener copy what you need from it first. Listen for every failure in the suite with `RefactorCircus\Keystone\Contracts\ActionFailedEvent`.

With `keen.failures` on, [Keen](https://github.com/Refactor-Circus/Keen) records failed actions in the audit log too, without the message or the input.

With [Spotlight](https://github.com/Refactor-Circus/Spotlight) installed, the events named in `almanac.spotlight.events` are tracked for signed-in users. Set `ALMANAC_SPOTLIGHT_ENABLED=false`, or turn off the `almanac.spotlight` flag, to stop. Almanac does not require Spotlight.

## Testing your app

```php
use RefactorCircus\Almanac\Facades\Almanac;
use RefactorCircus\Almanac\Testing\FakeSearchClient;

$search = Almanac::fakeSearchClient();
$search->respondWith(FakeSearchClient::response([
    ['_id' => 'doc:abc', '_score' => 1.0, '_source' => ['document' => $uuid, 'slug' => 'install-guide']],
]));

Almanac::fakeParser(['# Install guide', 'Mount the closer on the push side.']);
```

The fake search client keeps indices, aliases and bulk-written documents in memory, records every request, and answers searches from scripted responses. `Almanac::fakeParser()` delegates to `Tarmac::fakeParser()`. Nothing calls a cluster or a model.

## Not built yet

- **Grounded answers** (`POST answer`, `answer-question-tool`): an answer through a Cortex agent that must cite the retrieved passages, with checks that every cited passage exists and quoted spans appear verbatim.
- **Model-written chunk context** (contextual retrieval), per collection, with its cost shown.
- **Multimodal chunks** (figures and scanned pages) on Elasticsearch's `semantic` field type, once it leaves preview.
- **Model-assisted judging** for pooling, marked `source: model`.
- **Learning to rank** from online signals.

## What is not verified

The suite runs against an in-memory fake of Elasticsearch and Tarmac's fake parser: nothing here has been run against a real cluster. These are written against Elastic's documentation and need checking on a real 9.x cluster, with `ALMANAC_TEST_CLUSTER` set to run the opt-in `cluster` test group:

- the `rrf` retriever with `filter`, and `collapse` with `inner_hits` under a retriever, as Almanac sends them;
- `semantic_text` with `chunking_settings: {strategy: none}` filled by `copy_to` from `passage`;
- that a partial `update` of metadata fields does not re-run inference on `passage_semantic` (incremental writes rely on it);
- `text_similarity_reranker` with Almanac's settings, and the weighted `rrf` and `linear` retriever bodies;
- the synonyms API and the updateable `synonym_graph` search analyzer;
- the doctor's checks themselves.

## Testing

```bash
composer test
```

Runs static analysis, the format check, type coverage and the Pest suite.

## License

MIT. See [LICENSE.md](LICENSE.md).
