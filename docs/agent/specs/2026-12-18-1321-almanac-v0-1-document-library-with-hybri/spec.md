# Almanac: a document library with hybrid search and RAG retrieval

Converted from the approved draft (revision 2, 2026-12-18). The package is `refactor-circus/almanac` and the namespace `RefactorCircus\Almanac`. Config is `config/almanac.php`, abilities are `almanac.*` and the route prefix is `api/almanac`.

## Build amendments

The build decisions B-01 to B-17 in shape.md (decided during build, pending owner review) amend these criteria:

- **AC 3:** Tarmac is required at `^0.3`, the release that will carry `adopt()` and the `landing-ai` parser (B-13).
- **AC 25:** heading levels come from Markdown `#` marks in block text; a `title` block is level 1 and a `heading` block without marks is level 2 (B-13). Tarmac reports no heading level (AC 91 not built upstream).
- **AC 80, 84:** no Atrium module and no `atrium.enabled` flag in v0.1 (B-16).
- **AC 86:** `dromedarySource()` refuses unless every collection is public-only or the host passes `assumeRestrictedKey: true` (B-04).
- **AC 92–93:** the in-package fallbacks ship; Stretch is not changed (B-15).
- **AC 95:** `openapi.json` ships; the TypeScript client is deferred (B-16).
- **AC 99:** PHPStan level 7, as the suite runs it (B-17).
- **Guards:** the refusals the draft lists (eval gate, concrete-index alias, retiring the live generation, unknown owner types and taxonomies) are `ValidationException`s with a field key, per actions/domain-guards. Runtime failures (cluster errors, pipeline drift, inference not ready, fetch refused) are `AlmanacException` subclasses.
- **Q16:** no package search log (B-11).

## Goal

Give the suite a generic, application-agnostic **document library with retrieval**. A Laravel app registers documents (PDFs, Markdown, Office files Tarmac can parse), and the package parses, chunks, embeds and indexes them. It then answers three kinds of caller:

- **people** browsing and searching a library: ranked documents with facets, highlights and page links;
- **LLM agents** doing retrieval-augmented generation (RAG): grounded passages with stable ids and citations down to the page and the parsed block, under a token budget;
- **operators** running the index: generations, a gated alias swap and an offline evaluation harness with standard IR metrics.

Retrieval follows current practice (D-013 to D-015):
- hybrid lexical (BM25) plus semantic retrieval, fused with reciprocal rank fusion (RRF) through the Elasticsearch retrievers API;
- optional reranking with a cross-encoder through the Elasticsearch inference API;
- structure-aware chunks with page and block grounding;
- access control applied as a pre-filter on every retrieval path.

The legacy app's `Resource` domain is the source of the first set of **requirements**. It is not a compatibility contract: no query body, field name, slug rule or tuning number is carried over because the legacy app had it. What the host needs on top (owner types, legacy-compatible tool names, the earlier internal app's cutover) is in host-glue.md.

Read shape.md first for the decisions. They are cited here as D-nnn.

## Acceptance criteria

### Package and domains

1. `src/Domains/` holds these domains, each laid out per architecture/domain-modules:
   - `Library`: collections, publication rules and directory collections;
   - `Document`: documents, owners, terms, versions and chunks;
   - `Ingest`: flows, fetching, parsing through Tarmac and chunking;
   - `Index`: generations, the mapping, the writer, warm-up and compare;
   - `Search`: document search, passage retrieval, reading, the HTTP API and the MCP tools;
   - `Eval`: sets, queries, judgments and runs.

   Each domain loads its own `routes.php` inside the one package route group.
2. Domains reach Tarmac only through `RefactorCircus\Tarmac\Facades\Tarmac`, Tarmac's models (read-only) and its `ParseSettledActionEvent`. They reach Elasticsearch only through `Index\Contracts\SearchClient`, whose one adapter wraps `Stretch::connection()` (architecture/container-bindings). The ArchTest enforces both.
3. Composer `require`: PHP, Laravel, `laravel/mcp`, Keystone `^3`, Keen `^3`, Impex `^3`, Tarmac `^0.3` and Stretch `^1.1` (architecture/dependencies). The package:
   - does not `require` Cortex, Atrium, Dromedary or Spotlight, because none of its code calls their classes: Cortex registers suite MCP servers from Keystone's package registry, Atrium discovers `extra.atrium`, the Dromedary helper returns a plain config array, and Spotlight is pointed at the package's events from the host's Spotlight config (AC 84-88);
   - never `require`s a feature-flag package;
   - contains no `class_exists()` or `interface_exists()` guard on a suite class. The ArchTest forbids them;
   - switches each surface with a strict `almanac.{integration}.enabled` flag (AC 80).
4. The public entry point `Almanac` (facade) is thin (architecture/public-api): `register()`, `search()`, `retrieve()`, `read()`, `ingest()`, `collection()`, `generations()`, `fakeSearchClient()`, and `fakeParser()`, which delegates to `Tarmac::fakeParser`.
5. **Cluster requirements.** Elasticsearch 9.1 or later, with the inference endpoints named in config. `almanac:doctor` checks and reports, without writing:
   - the cluster version and each feature the config turns on (the `rrf` retriever with `filter`, `collapse` with `inner_hits` under a retriever, `semantic_text` with `chunking_settings.strategy: none`, `text_similarity_reranker`, synonym sets);
   - that every configured inference endpoint exists and answers;
   - that the alias, generations and mapping hashes agree with the database.

   A feature the cluster lacks fails boot of that feature with the doctor's message (for example "reranking is on but the cluster has no endpoint [x]"), never a silent fallback. The doctor's checks are listed under "What is not verified" until run against a real 9.x cluster (Q12).

### Models and migrations

6. One migration file per feature: `2026_01_01_000001_create_almanac_documents_tables.php`, `…_000002_…_index_tables.php` and `…_000003_…_eval_tables.php`. Table names come from `almanac.tables` through `Support\Tables` (models/migrations, models/models).
7. `DocumentModel` (`documents`):

   | Column | Notes |
   |---|---|
   | `id`, `uuid` | |
   | `slug` | Unique per collection; the public identifier (models/stored-identifiers, D-012) |
   | `collection` | Config key |
   | `title`, `description` | `description` nullable |
   | `language` | BCP 47 primary tag, default the collection's first language |
   | `source_type` | `url`, `disk`, `tarmac` or `inline` |
   | `source_url`, `source_disk`, `source_path` | Nullable |
   | `public_url` | Nullable; what citations link to |
   | `mime_type` | |
   | `status` | `DocumentStatus`: `draft`, `published` or `withdrawn` |
   | `visibility` | `DocumentVisibility`: `public`, `internal` or `restricted` (D-017) |
   | `principals` | JSON list of access tokens, used when `restricted` (D-017) |
   | `effective_at`, `expires_at` | Nullable |
   | `source_updated_at` | Nullable; the host's own change stamp |
   | `external_source`, `external_id` | Nullable; unique together |
   | `meta` | JSON |
   | timestamps, soft deletes | |
8. `DocumentOwnerModel` (`document_owners`): `document_id`, `owner_type` (a config key), `owner_key`, `label`, `position`. Unique (`document_id`, `owner_type`, `owner_key`). Owners are references resolved through the configured `OwnerResolver` (D-005), never morph-to rows of host tables. `label` is denormalised at write time so indexing never lazy-loads.
9. `DocumentTermModel` (`document_terms`): `document_id`, `taxonomy` (a config key), `value`. Unique (`document_id`, `taxonomy`, `value`).
10. `DocumentVersionModel` (`document_versions`), one row per content version:

    | Column | Notes |
    |---|---|
    | `document_id` | |
    | `version_key` | `sha256:{hex}` of the file when the package can read it, else `stamp:{source_updated_at}`, else `stamp:{updated_at}` (D-004) |
    | `tarmac_document_uuid`, `tarmac_parse_uuid` | Nullable |
    | `parser` | |
    | `chunker`, `chunker_hash` | The chunker key and the hash of its settings (D-015) |
    | `status` | `VersionStatus`: `pending`, `parsing`, `parsed`, `chunked`, `indexed`, `unparseable`, `failed` or `superseded` |
    | `page_count`, `chunk_count`, `chunks_written` | |
    | `failure` | Nullable |
    | `parsed_at`, `chunked_at`, `indexed_at` | |
    | timestamps | |

    `DocumentModel::currentVersion()` is the newest version whose key matches the document's current key.
11. `DocumentChunkModel` (`document_chunks`), the source of truth for what is indexed and cited (D-016):

    | Column | Notes |
    |---|---|
    | `document_version_id` | |
    | `ordinal` | 0-based reading order within the version |
    | `key` | Stable public id `{document uuid}:{content_hash first 16}` (D-016) |
    | `content` | The chunk body, Markdown |
    | `context` | The contextual prefix (title and section path, D-015) |
    | `content_hash` | sha256 of `context` + `content` + `chunker_hash` |
    | `token_count` | By the configured token estimator |
    | `page_start`, `page_end` | 1-based |
    | `section_path` | JSON list of heading titles, outermost first |
    | `kind` | `ChunkKind`: `text`, `table`, `figure`, `list` or `mixed` |
    | `blocks` | JSON list of `{ref, page, box}` from Tarmac (`ref` like `p3-b7`), empty for imported pages |
    | `language` | |

    Unique (`document_version_id`, `ordinal`) and (`document_version_id`, `key`).
12. `IndexGenerationModel` (`index_generations`): `uuid`, `name` (the concrete index `{alias}-{YmdHi}`, unique), `alias`, `connection`, `pipeline` (JSON: inference ids, analyzers, chunker settings), `pipeline_hash`, `status` (`GenerationStatus`: `building`, `live` or `retired`), `created_by` (morph, nullable), `pointed_at`, `retired_at`, `notes`, timestamps. At most one `live` row per alias. The writer enforces this, and a partial unique index enforces it where the driver supports one.
13. Eval tables (D-021):
    - `EvalSetModel` (`eval_sets`: `slug`, `collection`, `description`, `level` `document` or `chunk`, `primary_metric` default `ndcg@10`);
    - `EvalQueryModel` (`eval_queries`: `eval_set_id`, `key`, `kind` (a free label for per-kind breakdowns), `query`, `filters` JSON, `boosts` JSON, `notes`);
    - `EvalJudgmentModel` (`eval_judgments`: `eval_query_id`, `target` (a document slug or chunk key), `grade` 0-3, `source` `human`, `imported` or `model`, `judged_by` morph nullable, timestamps). Unique (`eval_query_id`, `target`);
    - `EvalRunModel` (`eval_runs`: `eval_set_id`, `target` (index or alias name), `generation_id` nullable, `settings` JSON (mode, rerank, k), `metrics` JSON, `queries` JSON (per query: ranks, retrieved targets, per-metric values, ms), `ran_by` morph, timestamps).
14. Every model has a policy, a JSON resource and a lifecycle event class per Eloquent hook it has (models/lifecycle-events). `DocumentModel` adds the five soft-delete hooks.
15. `DocumentModel` scopes `published()` (status published, not trashed, `effective_at` null or past, `expires_at` null or today or later), `expiredBetween($from, $to)`, `changedSince($since)` and `inCollection($key)`. They read only columns. Factories exist for every model; `DocumentFactory` has `published`, `withOwners`, `withTerms`, `restricted(principals)`, `fromUrl`, `fromDisk`, `expired` and `withChunks(n)`.
16. **Collections and publication.** Collections come from config (`almanac.collections`), never the database (D-002). Each has `kind` (`documents` or `directory`), `label`, `languages` (default `['en']`), `owner_types`, `taxonomies`, `publishable_types` (an allow-list on the `type` taxonomy; empty means any), `mimes`, `visibility_default`, `parser`, `chunker` overrides, `synonyms` (a synonym set id, AC 38), `redact` (bool, AC 35), for a directory collection `disk` and `prefix`, and `tool` (AC 64). `Library\Contracts\PublicationRule::publishes(DocumentModel): bool` decides publication. The default `ConfiguredPublicationRule` requires `published()`, an allowed type and an allowed MIME, and reads loaded relations only (an unloaded relation fails). A host binds its own rule.

### Ingestion

17. `RegisterDocumentAction` (`RegisterDocumentData`) creates or updates a document by (`external_source`, `external_id`) when both are given, else by (`collection`, `slug`). It replaces owners and terms when sent and leaves them when `Missing`. A changed version key (AC 10) creates a `pending` version and marks the previous pending one `superseded`. `UpdateDocumentAction`, `WithdrawDocumentAction`, `DeleteDocumentAction` and `PurgeDocumentAction` (AC 34) complete the set. Each is an action with an event pair (actions/actions-events).
18. `ImportDocumentPagesAction` (`ImportDocumentPagesData`: `document`, `version_key`, `pages` as 1-based page => Markdown, `parser` default `imported`) chunks pre-parsed Markdown with the Markdown chunker (AC 26) and marks the version `chunked` without calling Tarmac. It is the generic path for content parsed elsewhere.
19. `Ingest\Contracts\DocumentSource` (`chunk(?string $cursor, int $size, ?CarbonInterface $since): SourceChunk`) streams `RegisterDocumentData` items and the external ids that are gone. Flow `almanac:sync` (`SyncDocumentsFlow`) runs every source under `almanac.sources` as an Impex `batch()` of `RegisterDocumentAction`, and withdraws the gone ids.
20. `almanac:ingest` (`IngestDocumentsFlow`, arguments `?since`, `?documents` (slugs), `initial`, `reparse`, `rechunk`), in order:
    - ensure a live or building generation exists (AC 36), else fail before any write;
    - stand aside from an older run (AC 29);
    - resolve the window (AC 30);
    - warm inference when there are candidates (AC 31);
    - run one `batch()` of `ReconcileDocumentAction` over the candidates.
21. The candidates are every document (trashed included) changed in the window; documents whose `expires_at` fell between the window start minus one day and yesterday's end (an expiry touches no column); documents with a `pending` or `failed` current version; and all documents when `initial` is set. Keyset pagination on `id`.
22. `ReconcileDocumentAction` is one cheap, bounded batch item:
    - not published, trashed or gone: remove its chunks from every write target (AC 39), count `removed`;
    - published, with a `chunked` or `indexed` current version whose `chunker_hash` matches config, and neither `reparse` nor `rechunk`: write its stored chunks (incremental, AC 27); large documents defer to their own run;
    - published with a parsed version but a stale `chunker_hash`, or `rechunk`: re-chunk from the stored Tarmac parse without a new parse;
    - otherwise: start one `almanac:index-document` run with idempotency key `doc:{uuid}:{version_key}`, count `started`.

    It never parses inline and never waits.
23. `almanac:index-document` (`IndexDocumentFlow`; `document` uuid, `version_key`, `reparse`):
    1. Stand down with `superseded` or `removed` if the version is stale or the document is no longer published.
    2. Ensure a Tarmac document: adopt a disk source by path (AC 90), or fetch a URL source through `SafeFetcher` (AC 32). Record its uuid.
    3. `Tarmac::parse($document, $collectionParser)`; record the parse uuid.
    4. Wait on signal `parsed` (`timeoutAfter` = `ingest.parse_wait`, default 24 h). A timeout fails the version.
    5. Chunk the parse's blocks (AC 25), redact if the collection asks (AC 35), and store the chunks in one transaction; mark `chunked`.
    6. Warm inference (AC 31).
    7. Write with `WriteDocumentChunksAction`, a `ResumableAction` that writes `bulk_size` chunks per request and yields with cursor `{next ordinal}:{version_key}` before the queue ceiling (D-007).
    8. Mark the version `indexed` and the previous indexed version `superseded`.

    A parse failure retrying cannot fix marks the version `unparseable`, leaves the previously indexed chunks in place, and does not fail the scheduled run.
24. Listener `SignalIndexRunOnParseSettled` handles `ParseSettledActionEvent`: when a version references the parse, it calls `Impex::signalIfRunning($run, 'parsed', ['status' => …])`. A signal that arrives before the wait is held.
25. **Structure-aware chunking** (D-015). `Ingest\Contracts\Chunker::chunk(ChunkSource): list<ChunkData>`. The default `StructuredChunker` reads Tarmac blocks in reading order and:
    - drops page headers, footers and marginalia (as Tarmac's `MarkdownAssembler` does);
    - tracks the heading path from heading blocks (Markdown `#` levels in block text, or Tarmac's heading level when it reports one, AC 91) and starts a new chunk at every heading of level ≤ `chunking.split_level` (default 2);
    - keeps a table whole when it fits `chunking.max_tokens`; otherwise splits it by rows and repeats the header row in every part, and never splits a row;
    - keeps a figure with its caption;
    - packs consecutive text blocks into chunks of about `chunking.target_tokens` (default 350), never above `max_tokens` (default 512, below the 512-token input window of ELSER and E5 so nothing is truncated silently), splitting oversize blocks at sentence boundaries;
    - overlaps consecutive text chunks inside one section by `chunking.overlap_tokens` (default 50, about 15%); tables and figures are not overlapped;
    - may cross a page boundary inside one section, recording `page_start` and `page_end`;
    - records every contributing block's `ref`, `page` and `box`;
    - sets `context` to `"{title} › {section path}"` (deterministic, no model call).

    Config validation refuses `max_tokens` above the inference endpoint's declared window (`index.inference.*.max_input_tokens`). Token counts use `Ingest\Contracts\TokenEstimator` (default: characters / 4, conservative). The settings hash is `chunker_hash`.
26. `MarkdownChunker` applies the same rules to Markdown (headings by `#`, pipe tables as tables, `<!-- page N -->` markers or the page map from AC 18 for pages). It serves imported pages and directory collections.
27. **Incremental indexing.** Index `_id` is the chunk `key`, which carries the content hash. `WriteDocumentChunksAction` first reads the document's existing `_id`s in each write target (`_source: false`), then bulk-writes only the missing keys and deletes the keys no longer present. Unchanged chunks cost no inference. A document whose content did not change but whose metadata did (owners, terms, title, visibility, principals) is updated with a partial `update` that touches no `semantic_text` field, so it is not re-embedded (verified by the doctor, Q12).
28. `almanac:sweep` (`SweepDocumentsFlow`) runs `almanac:ingest` as a child with `initial`, because an Impex schedule passes no arguments. It carries owner and term changes that did not touch `updated_at`.
29. `Ingest\Concerns\StandsAsideFromOlderRuns`: a scheduled run skips while an older run of its slug is running, waiting, or pending within `overlap.pending_minutes`, and returns `skipped` (the window does not move); an `initial` run waits `overlap.wait_minutes` up to `overlap.max_waits` times, then runs with a warning. Different slugs never block each other (Q6).
30. `Ingest\Support\ImportWindow`: an explicit `since` wins; `initial` means null; otherwise the start of the slug's last completed (not skipped) run minus `window.overlap_minutes`; with no completed run, null (Q6).
31. `WarmInferenceAction` asks `Index\Contracts\InferenceWarmer::warm($inferenceId)` for every inference endpoint the pipeline uses, and returns `{ready, endpoints}`. The flow helper `WarmsInference` retries with `sleepUntil` up to `warm.attempts` times, then fails the run before any write: "The inference endpoint [x] did not answer after n attempts; nothing was written." It runs only when something will be written. `StretchInferenceWarmer` sends one inference request with a server-side `timeout` below the connection's HTTP timeout, on a client that is not the shared one (an adaptive-allocation endpoint can take minutes to scale up from zero).
32. `SafeFetcher` fetches a URL only from a host on the collection's `fetch.allowed_hosts`, `https` only, re-checks the host on each redirect (max 3), enforces `max_bytes` while streaming, and refuses private, loopback and link-local addresses after DNS resolution (OWASP SSRF guidance). A refusal fails the version as `unparseable` with the reason.
33. Every ingest outcome is counted in the flow result: `documents`, `chunks_written`, `chunks_unchanged`, `chunks_removed`, `removed`, `started`, `rechunked`, `superseded`, `unparseable`, `failed`, `batch_id`. The batch uses `ingest.chunk`, `ingest.allow_failures` (default 0.02) and `ingest.tries` (default 2).
34. **Deletion, retention and erasure** (D-025).
    - `WithdrawDocumentAction` and `DeleteDocumentAction` (soft) remove the document's chunks from every write target synchronously, then the next ingest reconciles anything missed.
    - Flow `almanac:prune` deletes, after `retention.trashed_days` (default 30), trashed documents with their versions and chunks, and versions `superseded` longer than `retention.superseded_days` (default 30).
    - `PurgeDocumentAction` (`almanac.documents.purge`) erases at once: index entries in every generation (live, building and retired), chunks, versions, owners and terms, the row itself, and the Tarmac document and parses when `purge_tarmac` is set. Eval judgments keep only the slug. Keen records the purge with ids, never content.
35. **PII.** A collection with `redact: true` passes every chunk through `Ingest\Contracts\Redactor` before it is stored or indexed. The default binding is `NullRedactor`, and `redact: true` with the null binding fails boot. Query text is never written to application logs. Search events carry the query only when `search.events.include_query` is on (default on), and the banner says that queries can hold personal data and where they go (Spotlight, if mapped).

### Index lifecycle

36. `CreateGenerationAction` (`almanac:index:create {--point} {--note=}`) creates `{alias}-{YmdHi}` with `Index\Support\IndexMapping::for($config)` and records a `building` generation with its `pipeline` and `pipeline_hash`. With `--point` and no live generation it points the alias at once (first install). It never deletes an index.
37. `IndexMapping` is strict (`dynamic: strict`). One index document is one chunk:

    | Field | Type |
    |---|---|
    | `collection`, `document`, `slug`, `version`, `chunk`, `kind`, `language`, `visibility` | keyword |
    | `principals` | keyword (D-017) |
    | `title` | text (collection language analyzer) with `.keyword` |
    | `section` | text, the section path joined with ` › ` |
    | `passage` | text: `context` + blank line + `content`, the collection language analyzer, with `.exact` (lowercase + whitespace + word-delimiter preserving the original, for part numbers and codes) and one `.{lang}` subfield per extra collection language |
    | `passage_semantic` | `semantic_text`, `inference_id` = `index.inference.semantic.id`, `search_inference_id` when set, `chunking_settings: {strategy: none}` (the package already chunked, so what is embedded is exactly what is cited) |
    | `ordinal`, `page_start`, `page_end`, `token_count` | integer |
    | `body_offset` | integer, `index: false` (where `content` starts inside `passage`) |
    | `file_url` | keyword, `index: false` |
    | `blocks` | object, `enabled: false` (stored for citations, never searched) |
    | one field per configured owner type and taxonomy | text with `.keyword` (`ignore_above` 256) |
    | `updated_at` | date |

    `passage` is written by the writer and copied to `passage_semantic` with `copy_to`. `pipeline_hash` is the sha256 of the canonical mapping, the settings (analyzers, synonym set ids) and the chunker hashes. A blank inference id is refused by config validation: an unnamed `semantic_text` resolves to the cluster default, which differs between versions.
38. **Analyzers and synonyms.** Each collection language maps to the Elasticsearch built-in language analyzer (`english`, `french`, `german`, …) for indexing. When the collection names `synonyms`, the search analyzer adds a `synonym_graph` filter with `synonyms_set` and `updateable: true`, so synonym edits apply without a reindex. `almanac:synonyms:put {set} {file}` loads a set through `SearchClient::putSynonyms()`, whose adapter calls Stretch's synonyms API (`putSynonym` with `refresh`). Synonyms apply to the lexical retriever only.
39. `Index\Services\ChunkWriter` writes to every write target: the live generation and every `building` one (D-006). It throws `IndexWriteException` on any item-level error, so the step retries. `bulk_size` defaults to 10 (inference runs inside the bulk; larger bulks time out under load).
40. `PointAliasAction` (`almanac:index:point {generation} {--force}`) moves the alias atomically in one `_aliases` call and marks the old generation `retired`, the new one `live`. With `lifecycle.require_eval` on (default) it refuses unless the target has a run on every eval set of its collections whose primary metric is at least the live generation's latest run minus `lifecycle.tolerance` (default 0.0), with at most `lifecycle.max_regressed_queries` queries (default: unlimited) whose primary metric fell. When the alias has no live generation, `--baseline={run}` names the run to beat (for example an imported external run, AC 69); without either, the first point is allowed and logged. `--force` overrides with a logged warning and a Keen record. It refuses to point when the alias name is an existing concrete index, and says how to migrate (create a new alias name, point readers at it).
41. `BackfillGenerationFlow` (`almanac:index:backfill {generation} {--rechunk}`) fills a building generation from `document_chunks`, never calling Tarmac. `--rechunk` re-chunks from stored parses first (for a chunker change). Documents with no chunked current version are listed as `unchunked` and left to `almanac:ingest`.
42. `CompareGenerationsAction` (`almanac:index:compare {from} {to} {--collection=} {--sample=50} {--seed=} {--key-field=document}`) samples documents and returns, per document, `match`, `content-differs`, `chunk-count-differs`, `missing-unpublished`, `missing` or `extra`, plus `truncated`. It accepts any index or alias name and a key field, so a foreign index can be compared. `--coverage-only` reports only `missing`, `missing-unpublished` and `extra`, for indexes whose unit differs (pages against chunks).
43. `RetireGenerationAction` (`almanac:index:retire {generation} {--delete}`) refuses the live generation and deletes the index only with `--delete`.
44. **Pipeline drift.** `ChunkWriter` refuses to write to a generation whose `pipeline_hash` differs from config: `PipelineChangedException`, "Create a new generation (almanac:index:create), backfill it, evaluate it and point the alias". Changing an inference endpoint, an analyzer, the owner types, the taxonomies or the chunker therefore always means a new generation.

### Retrieval

45. `SearchDocumentsAction` (`SearchDocumentsData`) returns ranked **documents**: `collection` (default `search.default_collection`), `query` (nullable), `filters` (owner type or taxonomy => list), `boosts` (boost owner type => list), `updated_from`/`updated_to`, `page`, `size` (clamped to `search.max_size`, default 20; `page * size` ≤ the rank window), `mode` (override, AC 46), `rerank` (bool override, AC 48), `highlight` (bool). It returns `{search_id, results, facets, truncated_facets}`.
46. **Retrieval modes** (D-013), `search.mode` default `hybrid`:
    - `lexical`: a `standard` retriever with a `bool` query: `must` a `multi_match` over `title^2`, `section^1.5`, `passage`, `passage.exact^2` and the `passage.{lang}` subfields; `should` the boost clauses (AC 47);
    - `semantic`: a `standard` retriever with a `semantic` query on `passage_semantic`, plus the boost clauses as `should`;
    - `hybrid`: an `rrf` retriever over the lexical and semantic retrievers, `rank_window_size` = `search.rank_window` (default 50), `rank_constant` = `search.rrf.rank_constant` (default 60), and optional per-retriever weights (`search.rrf.weights`, Elasticsearch 9.2+);
    - `linear` (optional): a `linear` retriever with `minmax` normalisation and configured weights, for collections where the eval shows it beats RRF.

    In every mode, all filters (collection, access, facet filters, date range) go in the retriever's `filter` (or the `bool.filter` of a standard retriever), so they pre-filter both the lexical and the semantic candidates. Nothing that restricts access is a `post_filter`.
47. **Boosts.** Owner types with `mode: boost` never exclude. Each boost value adds a `should` `match` (`operator: and`, `boost` = `search.boost_weight`, default 1.0) on the owner field and on `passage` inside the lexical retriever, and inside the semantic retriever's `bool`. A weight of 0 sends nothing. Filter-mode values match by word (`match`, `operator: and`) and are alternatives (`minimum_should_match: 1`).
48. **Reranking** (D-014), off by default (`search.rerank.enabled`). When on, the first-stage retriever is wrapped in a `text_similarity_reranker` with `field: passage`, `inference_id` = `search.rerank.inference_id` (required when enabled), `inference_text` = the query, and `rank_window_size` = `search.rerank.window` (default 50). `search.rerank.allow_failures` (default true where the cluster supports it) returns first-stage order when the reranker fails, and the result says so. A request may turn reranking off, never on when config has it off.
49. **Grouping.** `SearchDocumentsAction` collapses on `document` with `inner_hits` `best_chunks` (size `search.chunks_per_result`, default 3, sorted by score), so a document ranks by its best chunk. `_source` is limited to what the result row needs.
50. **Facets** (D-018). Facets are computed in a second request of the same `msearch` (no ranking, `size: 0`):
    - the candidate set is the access filter, the collection and the date range, plus, with a query, the lexical query OR the top `facets.sample_size` (default 100) semantic hits per shard through a `sampler`;
    - each facet aggregation is wrapped in a `filter` of every *other* facet filter (disjunctive faceting: selecting a vendor does not hide the other vendors);
    - `terms` (`facets.size`, default 20) with a `cardinality` of `document`, returned as `{value, documents}`, blanks dropped.

    Without a query, the action makes no semantic call: `size(0)`, unsampled facets for the filter fields up to `facets.all_size` (default 1000), and `truncated_facets` lists facets whose `sum_other_doc_count` > 0. Boost-only facets are `[]`.
51. **A document result** has `document` (slug), `title`, `collection`, `file_url` (`public_url`, else `source_url`, else null), `score` (relative, for ordering only), `owners` (type => labels), `terms`, `updated_at` and `passages`: up to `chunks_per_result` items of the passage shape in AC 52.
52. **A passage** (the unit agents cite) has:
    - `chunk` (key) and `document` (slug), `title`, `version`;
    - `text` (the chunk body, truncated to `search.max_passage_chars`, default 2000, at a word boundary, with `truncated: true` when cut);
    - `section` (the path as a list), `kind`;
    - `pages` `{start, end}` and `page_url` (`file_url#page={start}` when there is a URL; the RFC 8118 PDF fragment);
    - `blocks`: the grounding refs `{ref, page, box}` (omitted when `search.include_boxes` is off, default on for HTTP, off for MCP to save tokens);
    - `citation`: `{label, url}` with `label` = `"{title}, p. {start}"` or `"pp. {start}–{end}"`, plus `§ {last heading}` when there is one;
    - `highlights` when asked (AC 57).
53. **`RetrievePassagesAction`** (`RetrievePassagesData`), the RAG entry point (D-019). It takes the search inputs plus:
    - `top_k` (default 8, max `retrieve.max_k`, default 30);
    - `max_per_document` (default 3; diversity across sources);
    - `token_budget` (default 3000, max `retrieve.max_token_budget`): passages are added in rank order until the next would exceed it;
    - `expand`: `none` (default), `neighbors` (adds the previous and next chunk in the same section) or `section` (the whole section, capped by the budget). This is parent-document (small-to-big) retrieval: the matched chunk ranks, its context is returned;
    - `format`: `passages` (default) or `context` (adds a single string with each passage under a `[n]` marker and a numbered source list).

    It does not collapse. Overlapping text from expansion is merged, never duplicated. It returns `{search_id, passages, sources, context?, truncated, reranked}` where `sources` lists each cited document once.
54. **`ReadDocumentAction`** reads by `chunk` key (with `before`/`after` neighbours, each at most 3), by `page` (the page's chunks in order, with neighbouring pages at most 2), or by `section` path. It applies the same access rule and returns passages in the AC 52 shape. This is how an agent widens context after retrieval.
55. **Access control** (D-017). `Search\Contracts\AccessScope::for(?Authenticatable $actor): AccessFilter` turns the actor into allowed visibilities and principal tokens. The default `AbilityAccessScope`:
    - a guest (only when `search.guests` is on): `visibility: public`;
    - an actor with `almanac.documents.search`: `public` plus `internal` when they hold `almanac.documents.view-internal`;
    - `restricted` documents match when their `principals` intersect the actor's tokens, produced by `Search\Contracts\PrincipalResolver` (default: `user:{morph}:{key}` plus `role:{name}` for the actor's roles).

    `Search\Support\ScopedQuery` is the only place that builds the request filters, and every retrieval path (search, retrieve, read, facets, listing, collection tools, eval runs without `--unscoped`) goes through it. An arch test asserts that no other class adds a `filter` to a `SearchClient` request. Facet counts never include documents the actor cannot read. Optional defence in depth: `almanac:index:api-key {audience}` prints an Elasticsearch role descriptor with a document-level-security query on `visibility`/`principals`, for hosts that give each audience its own read key (Q15).
56. **Query understanding hooks.** `search.preprocessors` is an ordered list of `Search\Contracts\QueryPreprocessor` classes, each receiving and returning a `SearchDocumentsData`/`RetrievePassagesData` (they may rewrite the query, add filters or boosts, or switch mode). The package ships `TrimAndNormalize` (on by default) and `ExtractQuotedPhrases` (quoted text becomes a `match_phrase` must on `passage.exact`). The resolved request is returned in the result as `interpreted` when it differs from the input, so an agent can see what ran.
57. **Highlighting.** `highlight: true` adds the `unified` highlighter on `passage` (2 fragments, 150 characters), restricted to the body (`body_offset`). Semantic-only matches return no highlights; the passage itself is the evidence.
58. **Events.** `DocumentsSearchedActionEvent` and `PassagesRetrievedActionEvent` (search id, collection, mode, rerank, query when allowed, filters, result count, returned document slugs and chunk keys, ms, actor) fire after each query, outside any transaction. `DocumentReadActionEvent` fires from `ReadDocumentAction` with the `search_id` when the caller passes one, which links a read to the search that led to it (implicit feedback, AC 76). Keen does not record searches (D-010).
59. **Untrusted content.** Retrieved text is data from documents, not instructions. Tool descriptions and summaries say so. Passage text is never placed in a tool description, an MCP `instructions` field or a summary sentence, and control characters and zero-width characters are stripped from passage text at chunking time (OWASP LLM01 indirect prompt injection, LLM08).

### HTTP and MCP

60. Routes under the configured prefix (http/routes), each persisting to the same action as its MCP tool (http/request-persist), described in `openapi.json`:
    - `GET collections`, `GET collections/{collection}/filters` (the no-query listing);
    - `GET|POST documents`, `GET|PATCH|DELETE documents/{document}`, `POST documents/{document}/withdraw`, `POST documents/{document}/ingest`, `DELETE documents/{document}/purge`, `GET documents/{document}/versions`, `GET documents/{document}/chunks`, `GET documents/{document}/pages/{page}`;
    - `POST search`, `POST retrieve`, `GET chunks/{chunk}`;
    - `GET|POST generations`, `POST generations/{generation}/point`, `POST generations/{generation}/retire`, `POST generations/compare`;
    - `GET|POST evals`, `POST evals/{set}/runs`, `GET evals/{set}/runs`, `PUT evals/{set}/judgments`.
61. `AlmanacServer` (served at `mcp/almanac`, and over stdio as `php artisan mcp:start almanac` while `mcp.local.enabled`) offers:
    - read-only (`readOnlyHint: true`, `openWorldHint: false`): `retrieve-passages-tool`, `search-documents-tool`, `read-document-tool`, `list-filter-values-tool`, `list-collections-tool`, `show-document-tool`, `list-documents-tool`, `list-eval-runs-tool`;
    - write (`destructiveHint` set where true): `register-document-tool`, `ingest-document-tool`, `withdraw-document-tool`, `delete-document-tool`.

    Every tool declares an `outputSchema` and returns `structuredContent` that conforms to it, plus a text block (MCP 2025-06-18). Search and retrieve results add one `resource_link` per cited document page (`almanac://{collection}/{slug}/pages/{n}`, `audience: ["assistant"]`), and the server offers a resource template for those URIs and for `almanac://{collection}/{slug}/chunks/{chunk}`, served by `ReadDocumentAction`.
62. Tool descriptions say when to use each tool: `retrieve-passages-tool` to gather evidence to answer a question, `search-documents-tool` to find which documents exist, `list-filter-values-tool` before filtering by a name the agent has not seen, `read-document-tool` to widen context. They tell the agent to cite passages by their `citation` and never to cite a document it did not retrieve.
63. Every search and retrieve tool answers with a one-line summary (results, filters applied, mode, whether reranked, and when a filtered first page is empty: "list the filter values first"). Payloads stay under `mcp.max_output_bytes` (default 48 KiB); above that, passages are dropped from the end and the summary says how many.
64. **Collection tools.** A collection's `tool` config (`name`, `title`, `description`, `kind` `search` or `retrieve`, `parameters` renames) registers an extra read-only tool fixed to that collection. Its input schema has one `string[]` per filter owner type and taxonomy, named by the type's `parameter`, and one per boost owner type; its output schema's facet keys come from the same config. This lets a host present a corpus under its own tool name and vocabulary.
65. Errors: validation failures are protocol errors; an unknown collection, a document the actor cannot see (reported as not found), a cluster or inference failure are tool results with `isError: true` and a sentence the agent can act on (for example "The search cluster did not answer; retry in a minute").

### Directory collections and export

66. A `directory` collection indexes every `.md`/`.markdown` file under `disk`/`prefix` as one document (`slug` = the path relative to the prefix, without extension), chunked with `MarkdownChunker`. `almanac:index-directories` (`IndexDirectoriesFlow`) writes files modified in the window (modification times from the listing, no HEAD per file), removes documents whose file is gone, and on an empty listing removes nothing and logs a warning. It stands aside from older runs of itself only.
67. Directory documents are mirrored into `documents` (`source_type` `disk`, status `published`), so search, read, evals and citations treat both kinds alike. Optional YAML front matter (`title`, `owners`, `terms`, `visibility`, `principals`, `language`) fills the matching fields.
68. `ExportMarkdownAction` (`almanac:export-markdown {collection} {--disk=} {--prefix=} {--since=}`) writes each published document's chunks, in order and de-overlapped, to `{prefix}/{slug}.md` with front matter (title, file_url, owners, terms, version) and a `<!-- page N -->` marker at each page change. It removes files whose document is gone.

### Evaluation

69. **Formats.** `almanac:eval:import {set} {path} {--format=jsonl|trec}`:
    - `jsonl`: one query per line, `{id, query, kind?, filters?, boosts?, judgments: {target: grade}}`;
    - `trec`: a topics TSV (`id<TAB>query`) plus a qrels file (`query_id 0 target grade`), the format `trec_eval` and `ir_measures` read.

    Re-importing replaces the set's queries and imported judgments and keeps human ones. `almanac:eval:export-run {run}` writes a TREC run file (`query_id Q0 target rank score tag`) so results can be checked with standard tools. `almanac:eval:import-run {set} {path} {--label=}` stores a TREC run produced by another system as an `EvalRunModel` (`target` = the label, metrics computed by the package), so an external baseline can be compared and used as the gate's `--baseline`.
70. **Metrics** (`Eval\Support\Metrics`, pure functions with golden tests against hand-computed values):
    - `ndcg@k` with graded gains (`2^grade − 1`) and a `log2(rank + 1)` discount, the ideal ranking taken from all judgments of the query (Järvelin and Kekäläinen);
    - `recall@k` (relevant = grade ≥ `eval.relevant_grade`, default 1);
    - `mrr@k` (reciprocal rank of the first relevant, 0 when none in k);
    - `hit@k` (share of queries with a relevant result in k);
    - `judged@k` (share of the top k that has a judgment; a low value means the set needs judging before its numbers are trusted);
    - latency p50 and p95.

    Defaults: k = 10 for nDCG, MRR and Hit, and k = `search.rank_window` for Recall (it measures what the reranker can reach). Metrics are reported overall and per `kind`.
71. `RunEvalAction` (`almanac:eval {set} {--index=} {--mode=} {--rerank=} {--only=*} {--unscoped}`) replays each query through `SearchDocumentsAction` (document-level sets) or `RetrievePassagesAction` (chunk-level sets) against an index or alias, with mode and rerank overrides for ablations. By default it runs as a guest with access scoping on, so restricted documents are never judged leaked; `--unscoped` (requires `almanac.evals.run` and `view-internal`) runs without the access filter. It stores an `EvalRunModel`.
72. `--compare={run|index}` prints both runs, per-query deltas of the primary metric, the counts of improved and regressed queries, and a paired randomisation test p-value (10,000 permutations, seeded). The p-value is reported, never gated on. Sets under 30 queries print a warning that the comparison has little power.
73. Runs back the alias gate (AC 40). A set's `primary_metric` decides the gate; the default `ndcg@10` follows BEIR's choice of headline metric.
74. **Judging.** `PUT evals/{set}/judgments` and the Atrium Evals screen (AC 84) record human grades. Pooling: the screen shows the union of the top `eval.pool_depth` (default 10) results of the selected runs that have no judgment yet, so new modes and generations get judged where they differ. Model-assisted judging is later (L4); judgments carry `source`, and `source: model` judgments are excluded from the gate unless `eval.gate_on_model_judgments` is on.
75. `GET evals/{set}/runs`, `list-eval-runs-tool` and `almanac:eval:runs {set}` list runs with their metrics.
76. **Online signals** (optional). The search and read events (AC 58) carry `search_id`, so a host can compute zero-result rate, reformulation rate and read-through (a retrieval followed by a `read-document` of one of its results) from whatever analytics it uses. With Spotlight, the host names the three events in `spotlight` config (AC 88). The package ships no click-model or learning-to-rank (L5).

### Config

77. `config/almanac.php` is the only file that reads `env()` (architecture/configuration). Each section has a banner that states what it controls, the values it accepts and its security implications:

    | Section | Keys |
    |---|---|
    | `tables` | |
    | `routes` | `enabled`, `prefix`, `middleware` (default `['api', 'auth:api']`; the banner names `auth`) |
    | `mcp` | `web.enabled`, `local.enabled`, `max_output_bytes` |
    | `collections` | AC 16 |
    | `owners` | type => `resolver` (`config` or `model`, or a class), `model`, `label_attribute`, `field`, `parameter`, `mode` (`filter` or `boost`), `label`, plus resolver-specific options (such as `expand_ancestors`) passed to the resolver |
    | `taxonomies` | type => `field`, `parameter`, `mode` |
    | `sources` | |
    | `ingest` | `parser`, `parse_wait`, `chunk`, `allow_failures`, `tries`, `bulk_size`, `resume_margin_seconds` |
    | `chunking` | `target_tokens`, `max_tokens`, `overlap_tokens`, `split_level`, `token_estimator` |
    | `fetch` | `allowed_hosts`, `max_bytes`, `timeout` |
    | `index` | `connection`, `write_connection`, `alias`, `inference.semantic.{id, search_id, max_input_tokens}` |
    | `warm` | `enabled`, `request_timeout`, `wait_seconds`, `attempts` |
    | `overlap`, `window` | |
    | `search` | `default_collection`, `guests`, `mode`, `rank_window`, `rrf.{rank_constant, weights}`, `linear.{weights, normalizer}`, `rerank.{enabled, inference_id, window, allow_failures}`, `boost_weight`, `max_size`, `chunks_per_result`, `max_passage_chars`, `include_boxes`, `facets.{sample_size, size, all_size}`, `preprocessors`, `events.include_query` |
    | `retrieve` | `default_k`, `max_k`, `default_token_budget`, `max_token_budget`, `max_per_document` |
    | `access` | `scope`, `principal_resolver` |
    | `retention` | `trashed_days`, `superseded_days` |
    | `lifecycle` | `require_eval`, `tolerance`, `max_regressed_queries` |
    | `eval` | `relevant_grade`, `pool_depth`, `gate_on_model_judgments` |
    | `schedule` | `enabled`, `crons` |
    | `authorization`, `abilities`, `policies` | |
    | `audit` | `enabled` |
    | `cortex` | `enabled`, `server`, `tools` |
    | `atrium` | `enabled` |
78. Safe defaults: no collections, no sources; schedule off (`ALMANAC_SCHEDULED=false`, the package lands dormant); guests off; `require_eval` on; no default inference id (boot refuses to write without one); reranking off; `fetch.allowed_hosts` empty; `include_query` on with its PII banner.
79. `schedule.crons` (slug => cron) is merged into `impex.schedule` at boot only while `schedule.enabled` is on. Slugs: `almanac:sync`, `almanac:ingest`, `almanac:index-directories`, `almanac:sweep`, `almanac:prune`.
80. Integration flags, each checked strictly (architecture/service-providers): `routes.enabled`, `mcp.web.enabled`, `mcp.local.enabled`, `audit.enabled`, `cortex.enabled`, `atrium.enabled`, `schedule.enabled`. `ConfigTest` asserts each default and env override and that `ConfigShape::assertFollowsSuitePattern('almanac', …)` passes.

### Integrations

81. **Keen** (required). Register, update, withdraw, delete, purge, ingest-requested, import-pages, generation create, point (and forced point) and retire, and eval runs and judgments record through Keen via their action events. `Keen::authorizeHistory('almanac', …)` sits behind `almanac.audit.view`, with the record's `view` policy for one subject. `audit.enabled` off records nothing.
82. **Abilities** (Keystone `Abilities`, served by Guardian when the host has it). `PermissionsTest` asserts the grants:

    | Ability | Granted to |
    |---|---|
    | `almanac.documents.search` | admin, member |
    | `almanac.documents.view-internal` | admin |
    | `almanac.documents.manage` | admin |
    | `almanac.documents.purge` | admin |
    | `almanac.indexes.manage` | admin |
    | `almanac.evals.run` | admin |
    | `almanac.evals.judge` | admin |
    | `almanac.audit.view` | admin |

    `search.guests` on lets unauthenticated callers use the search, retrieve and read routes and tools with the `public` scope. Its banner says that everything `public` in the index is then world-readable, including to anonymous agents.
83. **Owner resolvers.** `Document\Contracts\OwnerResolver` resolves `(type, key)` to a label (and, optionally, ancestor owners of other configured types). The package ships `ConfigOwnerResolver` (the key is the label) and `ModelOwnerResolver` (an Eloquent model, a key column and a label attribute). Hosts bind others (the host app binds a Showroom resolver, host-glue.md §3).
84. **Atrium.** A JS-only module declared in `composer.json` `extra.atrium`, built to `dist/atrium/`, toggled by `atrium.enabled`:
    - **Documents**: list with status, version, chunk count and ingest state; filters by collection, owner, type and visibility;
    - **Document**: versions with their Tarmac parse link, chunks with page and section, re-ingest, withdraw and purge;
    - **Search playground**: query box, mode and rerank toggles, facets, passages with citations, page links and block boxes, and the `interpreted` request;
    - **Indexes**: generations, compare results, eval runs per generation, point;
    - **Evals**: sets, runs side by side with per-query deltas, and the pooled judging view (AC 74).
85. **Cortex.** The `cortex` section has `enabled` (default true), `server` (`almanac`) and `tools` (null means all). Cortex reads it from Keystone's package registry and offers the tools as `almanac__{tool}`. No Cortex class is referenced.
86. **Dromedary.** `Almanac::dromedarySource(string $label = 'Documents'): array` returns a source config (`driver` `elasticsearch`, the read connection, `only` the alias, `hidden_columns` `['passage_semantic', 'passage_semantic.*', 'principals', 'blocks']`, `share_rows` true, and `notes` that say one row is one chunk, `page_start` is 1-based, and that meaning-based search belongs to `retrieve-passages-tool`). A test proves every mapped field except the hidden ones is ES|QL-readable. Dromedary bypasses the package's access scope, so the banner says to register it only on an alias whose documents are all `public`, or with a read key restricted by AC 55's role descriptor (Q4).
87. **Tarmac** (required). Ingest parses only through Tarmac (D-003).
88. **Spotlight** (no dependency). The README shows the host config that tracks `DocumentsSearchedActionEvent`, `PassagesRetrievedActionEvent` and `DocumentReadActionEvent` by name. Spotlight never tracks guests, so guest traffic is visible only through the host's own handling of the events (Q16).

### Upstream work

89. **Tarmac: `landing-ai` parser** (a Tarmac spec, listed as a dependency). It implements `Parser`: `begin()` sends a synchronous ADE parse for documents within the sync limits and otherwise starts an async parse job and returns `PendingParse`; `poll()` reads the job; blocks keep the page, the box (`grounding: measured`) and the type; the model is configurable.
90. **Tarmac: store by path.** `Tarmac::adopt(string $disk, string $path, string $name, ?string $mimeType = null)` registers a document without copying it; size and sha256 are streamed; `documents.max_bytes` still applies.
91. **Tarmac (nice to have):** blocks report a heading level when the parser knows it, and `ParseModel::pageMarkdown(): array<int,string>`. Until then the chunker reads Markdown heading marks in block text.
92. **Stretch:** `ClientContract::inference(string $inferenceId, array $input, ?string $timeout = null): array` and `aliasTargets(string $alias): list<string>`. Until they land, `StretchInferenceWarmer` uses the connection's native client on its own manager, and `AliasReader` reads `indices()`.
93. **Stretch:** `RetrieverBuilder::textSimilarityReranker()`, `linear()` and weighted `rrf()` entries. Until they land, `Search\Support\RetrieverBody` builds those three retriever bodies as arrays and passes them through `retriever()`.

### Docs

94. The README covers installation and cluster requirements (AC 5), collections, owners and access, registering and ingesting (and what each parse costs), chunking, the retrieval modes and when to turn on reranking, the RAG retrieval contract (passages, citations, budgets, expansion), the MCP tools, the index lifecycle runbook (create, backfill, eval, point, retire), evaluation (formats, metrics, judging, the gate), deletion and erasure, guest exposure, the Dromedary source, "Not built yet" (the L items) and "What is not verified".
95. A Boost skill at `resources/boost/skills/almanac-development/SKILL.md`. `openapi.json` and `@refactor-circus/almanac-client`, generated by `composer client:generate`.
96. `CHANGELOG.md` "Unreleased" lists v0.1.0.

### Tests

97. Tests follow testing/test-layers:
    - **Actions**: register/update/withdraw/delete/purge; import pages; reconcile (each branch); IndexDocumentFlow (stale, superseded, unparseable, signal before wait, resume mid-write, re-chunk without re-parse); the chunkers (headings and section paths, tables kept whole and split by row with header, figures and captions, page spans, overlap, `max_tokens` never exceeded, block refs, deterministic keys); incremental writes (unchanged chunks not sent, removed chunks deleted, metadata-only update has no `semantic_text` field); window, stand-aside and warm-up; the writer (dual targets, item errors, pipeline drift); generations (create, point with and without eval, tolerance and regressed-query rules, concrete-alias refusal, retire); compare; retention and purge (every generation touched);
    - **Retrieval** request bodies per mode (lexical, semantic, hybrid, linear, with and without rerank), filters only inside retriever filters, boosts, collapse, disjunctive facets, the no-query listing, retrieve (top-k, per-document cap, budget, expansion de-duplication, `context` markers), read, preprocessors and `interpreted`;
    - **Access**: guests see only `public`; `internal` needs the ability; `restricted` needs a principal; facets, listing, read, collection tools and eval runs are all scoped (one dataset, every path);
    - **Eval**: metric golden values (graded nDCG, recall, MRR, hit, judged), TREC import and export round-trip, the randomisation test with a seed;
    - **HTTP**: each route's status, validation and authorization;
    - **MCP**: tool schemas (collection tools included), `structuredContent` validates against `outputSchema`, `resource_link`s, summaries, `isError` cases, the byte budget.
98. Elasticsearch is a `FakeSearchClient` that records requests and returns scripted responses; Tarmac is `Tarmac::fakeParser()`. Nothing calls a model or a cluster. An opt-in `@group cluster` suite (skipped unless `ALMANAC_TEST_CLUSTER` is set) runs the doctor and one hybrid, rerank and collapse request against a real cluster, to close Q12.
99. The ArchTest covers the baseline presets, the Tarmac and Stretch seams (AC 2), `ScopedQuery` as the only filter builder (AC 55), no `class_exists`/`interface_exists` on suite classes (AC 3), and no `env()` outside config. `composer test` (Pint, PHPStan level 7, type coverage 100%, Pest) passes.

### Later (not in v0.1.0)

- **L1. Grounded answers** (D-020): `AnswerQuestionAction`, `POST answer` and `answer-question-tool`, through a Cortex concrete agent, behind `almanac.answer.enabled` (off). The agent receives the `context` format of AC 53 and must cite `[n]` markers; the action then checks every cited marker exists, every sentence with a factual claim cites at least one passage, and quoted spans appear verbatim in the cited passage (as Tarmac's `not_found_in_source` check does). An answer that fails the checks is replaced by "The library does not say" plus the passages. Answers are recorded through Keen with the cited chunk keys. Requires Cortex as a `require` when built.
- **L2.** Model-written chunk context (contextual retrieval), a per-collection opt-in with its cost shown.
- **L3.** Multimodal chunks (figures and scanned pages) on Elasticsearch's `semantic` field type, once it leaves preview.
- **L4.** Model-assisted relevance judgments for pooling, marked `source: model`.
- **L5.** Learning-to-rank from online signals.

## Design

### Shape of a request through the system

```
host DocumentSource --almanac:sync--> documents (+owners, terms, versions)
                                                     |
almanac:ingest -- batch ReconcileDocumentAction
   |  remove (unpublished) / write stored chunks (incremental) / re-chunk / start run:
   v
almanac:index-document (per version, idempotent)
   adopt|fetch -> Tarmac::parse -> wait "parsed" -> Chunker -> [Redactor] -> document_chunks
   -> warm -> WriteDocumentChunksAction (resumable, diffed by chunk key)
                                                     |
                     ChunkWriter -> live + building generations behind {index.alias}
                                                     |
   ScopedQuery (access + filters) -> SearchDocumentsAction | RetrievePassagesAction | ReadDocumentAction
      <- HTTP / MCP tools + resources / collection tools / Atrium / Eval runner
```

### Index document (one chunk)

```json
{
  "collection": "manuals",
  "document": "9b2c…",
  "slug": "door-closer-installation-2026",
  "version": "sha256:4be1…",
  "chunk": "9b2c…:a1f3c09e77d2b410",
  "ordinal": 41,
  "title": "Door closer installation guide",
  "section": "Installation › Adjusting the backcheck",
  "kind": "text",
  "language": "en",
  "visibility": "public",
  "principals": [],
  "page_start": 14, "page_end": 15,
  "passage": "Door closer installation guide › Installation › Adjusting the backcheck\n\nTurn the BC valve clockwise to…",
  "body_offset": 72,
  "blocks": [{"ref": "p14-b6", "page": 14, "box": {"left": 0.08, "top": 0.61, "width": 0.84, "height": 0.12}}],
  "file_url": "https://cdn.example.com/door-closer-installation-2026.pdf",
  "manufacturer_names": ["Acme"],
  "type": ["Instructions"],
  "token_count": 318,
  "updated_at": "2026-02-03T00:00:00Z"
}
```

### Hybrid retrieval with reranking (documents)

```json
{
  "retriever": {
    "text_similarity_reranker": {
      "retriever": {
        "rrf": {
          "retrievers": [
            {"standard": {"query": {"bool": {
              "must": [{"multi_match": {"query": "adjust backcheck", "fields": ["title^2", "section^1.5", "passage", "passage.exact^2"]}}],
              "should": [{"match": {"product_line_names": {"query": "4040XP", "operator": "and", "boost": 1.0}}}]}}}},
            {"standard": {"query": {"bool": {
              "must": [{"semantic": {"field": "passage_semantic", "query": "adjust backcheck"}}],
              "should": [{"match": {"product_line_names": {"query": "4040XP", "operator": "and", "boost": 1.0}}}]}}}}
          ],
          "filter": [
            {"term": {"collection": "manuals"}},
            {"bool": {"should": [{"term": {"visibility": "public"}}, {"terms": {"principals": ["role:member"]}}], "minimum_should_match": 1}},
            {"bool": {"should": [{"match": {"manufacturer_names": {"query": "Acme", "operator": "and"}}}], "minimum_should_match": 1}}
          ],
          "rank_window_size": 50,
          "rank_constant": 60
        }
      },
      "field": "passage",
      "inference_id": "my-reranker",
      "inference_text": "adjust backcheck",
      "rank_window_size": 50
    }
  },
  "collapse": {"field": "document", "inner_hits": {"name": "best_chunks", "size": 3,
    "_source": ["chunk", "passage", "body_offset", "section", "kind", "page_start", "page_end", "blocks"]}},
  "_source": ["document", "slug", "title", "file_url", "version", "updated_at"],
  "from": 0, "size": 10
}
```

The access clause is one `ScopedQuery` output and appears in the filter of every request the package sends. Facets travel as the second body of the same `_msearch` (AC 50).

### Retrieve response (agent view)

```json
{
  "search_id": "01JF…",
  "passages": [
    {"n": 1, "chunk": "9b2c…:a1f3c09e77d2b410", "document": "door-closer-installation-2026",
     "title": "Door closer installation guide", "section": ["Installation", "Adjusting the backcheck"],
     "pages": {"start": 14, "end": 15}, "page_url": "https://cdn.example.com/door-closer-installation-2026.pdf#page=14",
     "citation": {"label": "Door closer installation guide, pp. 14–15 § Adjusting the backcheck", "url": "…#page=14"},
     "text": "Turn the BC valve clockwise to…"}
  ],
  "sources": [{"document": "door-closer-installation-2026", "title": "Door closer installation guide", "url": "…"}],
  "truncated": false,
  "reranked": true
}
```

### Chunking

Block stream (reading order) → drop furniture → heading tracker (section path) → segmenter (text runs, tables, figures with captions) → packer (target, max, overlap within a section) → `ChunkData` (`content`, `context`, pages, blocks, kind, token count) → key `{document uuid}:{sha256(context+content+chunker_hash)[0:16]}`. The key is stable across re-ingests of identical content, which is what makes incremental writes (AC 27) and chunk-level judgments (AC 13) survive a reparse that changes nothing.

### Resumability

- **Parsing** belongs to Tarmac: a long document is an async parse job polled by Tarmac's own Impex run; the ingest run waits on a held signal and costs nothing meanwhile.
- **Writing** belongs to this package: `WriteDocumentChunksAction` checkpoints `{next ordinal}:{version_key}` and yields once fewer than `queue timeout − resume_margin_seconds` remain. A resumed step whose version key no longer matches starts again.

### Files (abridged)

```
src/
  Almanac.php, AlmanacServiceProvider.php, Facades/Almanac.php, Support/{Tables,AlmanacAbilities}.php
  Domains/Library/{Contracts/PublicationRule.php, Services/ConfiguredPublicationRule.php, Support/Collections.php, Actions/{IndexDirectory,ExportMarkdown}Action.php, Flows/IndexDirectoriesFlow.php}
  Domains/Document/{Models/*, Actions/{Register,Update,Withdraw,Delete,Purge}DocumentAction.php, Actions/ImportDocumentPagesAction.php, Data/*, Contracts/OwnerResolver.php, Services/{ConfigOwnerResolver,ModelOwnerResolver}.php, Http/*, Mcp/*, Policies/*, Resources/*, Events/*}
  Domains/Ingest/{Contracts/{DocumentSource,Chunker,TokenEstimator,Redactor}.php, Flows/{SyncDocuments,IngestDocuments,IndexDocument,SweepDocuments,PruneDocuments}Flow.php, Actions/{ReconcileDocument,WriteDocumentChunks,ChunkVersion}Action.php, Listeners/SignalIndexRunOnParseSettled.php, Services/{StructuredChunker,MarkdownChunker,NullRedactor}.php, Support/{ImportWindow,SafeFetcher,CharTokenEstimator}.php, Concerns/{StandsAsideFromOlderRuns,WarmsInference}.php}
  Domains/Index/{Contracts/{SearchClient,InferenceWarmer}.php, Models/IndexGenerationModel.php, Actions/{Create,Ensure,Point,Retire,Compare}…Action.php, Actions/WarmInferenceAction.php, Flows/BackfillGenerationFlow.php, Services/{StretchSearchClient,StretchInferenceWarmer,ChunkWriter,AliasReader}.php, Support/{IndexMapping,Pipeline}.php, Console/{Doctor,Synonyms,ApiKeyRole}Command.php}
  Domains/Search/{Actions/{SearchDocuments,RetrievePassages,ReadDocument}Action.php, Data/*, Contracts/{AccessScope,PrincipalResolver,QueryPreprocessor}.php, Support/{ScopedQuery,RetrieverBody,Facets,Citations,Budget}.php, Http/*, Mcp/{Server,Tools/*,Resources/DocumentPageResource.php,Requests/*}, Events/*}
  Domains/Eval/{Models/*, Actions/{ImportEvalSet,RunEval,RecordJudgments}Action.php, Support/{Metrics,PairedTest,TrecFormat}.php, Console/*, Http/*, Mcp/*}
```

## As built

Recorded at verification, 2026-12-18. Decisions B-01..B-17 (shape.md) were made during the build and are pending owner review.

**Dependencies**
- `composer.json` requires `refactor-circus/tarmac: ^0.3`, but no such release exists yet. Locally the gitignored `composer.local.overrides.json` links the unmerged Tarmac job worktree `Tarmac--2026-12-18-1307-landingai-parser` as `0.3.x-dev`. CI cannot install until that branch is merged and `0.3.0` is tagged. Tarmac did not build AC 91, so headings take their level from the Markdown `#` marks.
- Stretch is unchanged (B-15). `StretchSearchClient` and `StretchInferenceWarmer` reach the native client for `inference`, alias targets and the rerank, linear and weighted-rrf bodies.

**Layout differences from the planned tree**
- There is no `AliasReader`: alias reads are `SearchClient::aliasTargets()`.
- `PairedTest` shipped as `Eval\Support\PairedRandomisation`, with a seeded Park-Miller generator; SplitMix64 overflows PHP integers.
- `ImportDocumentPagesAction`, `PurgeDocumentAction` and backfill live in the Ingest domain.
- `ExportMarkdownAction` and the directory flow live in the Library domain.
- No `ChunkVersionAction`, `EnsureGenerationAction` or `PruneDocumentsFlow`. Their work is done by `ReconcileDocumentAction`, by `ChunkWriter::checkedTargets()` inside the ingest flow and by `PruneFlow` respectively.
- `almanac:index:api-key {public|internal} {--principal=*}` (`ApiKeyRoleCommand`) prints a create-API-key body. Its document-level-security query is `AccessFilter::clause()`.

**Behaviour worth knowing**
- A registered document is `published` by default.
- MCP validation failures are `isError` tool results, not protocol errors (AC 65). laravel/mcp 1.4 converts the `ValidationException`.
- The ingest route and `ingest-document-tool` run `ReconcileDocumentAction` for that one document. They return its outcome (written, rechunked, started, removed or skipped), and the route answers 202.
- MCP answers leave out block boxes; HTTP keeps them.
- Search, as built:
  - The facet sampler runs lexical or semantic, never both.
  - A failing reranker is retried once without reranking.
  - Quoted phrases are `must` clauses.
  - The synonym analyzer applies to the whole `multi_match`.
  - A search with no query returns facets only.
  - Reads go through the index.
  - Retrieval may return fewer than `top_k` passages after the per-document cap and the budget.
- Idempotency keys for repeat index runs take a `:n` suffix.
- `openapi.json` is generated against the default config (no collections), so the collection enum is empty.
- `ExportMarkdownAction` is exempt from the transaction arch rule: it writes files, not rows.

**Not run**
- The opt-in cluster suite (`tests/Feature/Cluster`, `ALMANAC_TEST_CLUSTER`). No local Elasticsearch was available, and the build started no services.
- The Q12 cluster checks are still to be done on a real 9.x cluster:
  - the `rrf` retriever with `filter`;
  - `collapse` with `inner_hits` under a retriever;
  - `semantic_text` with chunking strategy `none`, filled through `copy_to`;
  - a partial update not re-running inference;
  - the rerank, `linear` and weighted-`rrf` bodies;
  - the synonyms API;
  - the doctor's own checks.

**Follow-ups**
- Tarmac:
  - merge the LandingAI parser and `Tarmac::adopt()`, then tag `0.3.0`;
  - add `Tarmac::delete()`, so purge stops calling the internal `DeleteDocumentAction`;
  - AC 91: heading levels and `pageMarkdown()`.
- Stretch:
  - `ClientContract::inference()` and `aliasTargets()`;
  - `RetrieverBuilder::textSimilarityReranker()`, `linear()` and weighted `rrf()`.
- Impex: `runSync` / `Flows::run` mishandles parked signal and timer steps. Found by the ingest work; not fixed here because Impex is a sibling.
