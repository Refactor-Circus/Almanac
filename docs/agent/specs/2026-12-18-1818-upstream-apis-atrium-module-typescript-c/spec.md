# Upstream APIs, Atrium module, TypeScript client, Keen 4

## Goal
Move Almanac onto the upstream APIs its v0.1 worked around (Tarmac's delete and heading levels, Stretch's retrievers and inference, Impex's parked flows under `runSync`, Keen 4's package-owned history), and ship what v0.1 cut (B-16): an Atrium module for librarians and operators, and a typed TypeScript client for the JSON API.

## Acceptance criteria

Purge and chunking (Tarmac)
1. Purging with `purge_tarmac` deletes each Tarmac document through `Tarmac::delete()`; Almanac imports no Tarmac action, and the ArchTest has no allow-list entry for one.
2. The structured chunker uses a block's Tarmac heading `level` when it has one (over Markdown marks, for `title`, `heading` and one-line text blocks), and still reads `#` marks when it has none.

Search (Stretch)
3. Hybrid search sends Stretch's `rrf` retriever (weighted entries when `search.rrf.weights` is set) with `rank_window_size`, `rank_constant` and the scoped filters in `filter`; linear mode sends Stretch's `linear` retriever with each entry's weight and normalizer; reranking wraps either in Stretch's `text_similarity_reranker`. Golden tests pin the bodies.
4. An unknown `search.linear.normalizer` fails with a `ConfigurationException` naming the entry.
5. `StretchSearchClient::aliasTargets()` and `inference()` go through the Stretch client (`[]` for a missing alias), a Stretch failure becomes a `SearchClusterException` naming the operation; `inferenceEndpoint()` and `info()` keep the native client.
6. Only the SearchClient adapter, the inference warmer and `RetrieverBody` use Stretch, and `RetrieverBody` uses only its query types (never the client, facade or connection).

Flows (Impex)
7. The index flow run with `runSync` (`Flows::run`) parks on Tarmac's `parsed` signal, comes back `waiting` with nothing written, and resumes once when the parse settles; one that never settles fails the version after `ingest.parse_wait`. No test starts a flow through the queue to dodge `runSync`.

Keen 4
8. `almanac.keen.history.routes` and `almanac.keen.history.mcp` are strict booleans, `true` by default, with env overrides; the config follows the suite pattern.
9. With the routes flag on, `GET {prefix}/history` (`almanac.history.index`) is registered in Almanac's own API group (refusing guests, needing `almanac.audit.view` for the whole history); off, no route.
10. `AlmanacServer` offers `list-almanac-history-tool` exactly once per context while the MCP flag is on and Almanac audits, and not otherwise.

Tests and dependencies
11. Every test runs with `Http::preventStrayRequests()`, also after `rebootWith()`; the default suite reaches no Elasticsearch cluster, LandingAI or LLM.
12. `composer.json` requires `refactor-circus/keen ^4.0`, `keystone ^4.0`, `tarmac ^0.3`, `stretch ^1.2` and `impex ^3.1`.

TypeScript client
13. `client/` is `@refactor-circus/almanac-client`: `schema.d.ts` generated from `openapi.json` with `openapi-typescript`, a `createAlmanacClient({ baseUrl, ... })` over `openapi-fetch`, built to `client/dist`; `composer client:generate` exports the document, generates and builds the client, and stamps `client/openapi.sha256`.
14. `composer test` fails when `openapi.json` is stale against a fresh export, or when the client's stamp does not match `openapi.json`; the document has every route (27 operations, history included).

Atrium module
15. `atrium/` builds with the Atrium SDK into the committed `dist/atrium` (`atrium.js`, `atrium.css`, `integration.json`, `build.json`); `extra.atrium` declares the key `almanac`, the script, the style and the integration manifest; a PHP test fails when the build is stale against its sources.
16. The integration manifest declares navigation, these screens, and a page for each: library (collections with their documents, filterable by collection and status), document detail (metadata, versions, chunks with section path and page citations, ingest action), search playground (query, mode `hybrid|lexical|semantic|linear`, rerank toggle, collection and facet filters, results with passages and citations; retrieve passages), evals (sets and runs with metrics) and generations (list, point a generation, compare two).
17. The module registers three widgets (library overview per collection, live index generation, latest eval run) and a ⌘K search source over `POST /search`; every widget and search source declared in the manifest has a component or resolver, and every i18n key used exists.
18. Each page and widget passes WCAG 2.2 AA checks in Vitest: labelled form controls, named icon-only buttons and links, text (not colour alone) on status badges, results and errors announced in `role="status"` / `role="alert"` regions.
19. `pnpm typecheck`, `pnpm test` and `pnpm build` pass in `atrium/`; `npm run typecheck` passes in `client/`.
20. CI has a `client` job (regenerate, type-check, fail on a diff in `openapi.json` or `client/`) and a `ui` job (install the Atrium module with the frozen lockfile, type-check, test, build, fail on a diff in `dist/atrium`).

## Design

- `PurgeDocumentAction`: `Tarmac::delete($uuid)` for each Tarmac document uuid the document and its versions reference (false for one already gone).
- `SourceBlock` gains `?int $level`; `VersionChunker::fromParse()` passes `BlockModel::$level`; `StructuredChunker` prefers it.
- `RetrieverBody` composes with `RetrieverBuilder` (`weighted`, `rrf`, `linear`, `textSimilarityReranker`); `Normalizer::tryFrom(SearchSettings::linearNormalizer())`. Lexical and semantic modes stay standard retrievers with `bool.filter`.
- `StretchSearchClient::aliasTargets()` → `$this->write()->aliasTargets($alias)`, `inference()` → `$this->write()->inference($id, $input, timeout: $timeout)`, both through `run()` (→ `SearchClusterException`).
- Config `almanac.keen.history.{routes,mcp}`; `AlmanacServiceProvider::registerHistoryRoute()` loads `Keen::historyRoutes('almanac')` through `loadApiRoutesFrom()`; `AlmanacServer::createContext()` spreads `Keen::historyTools('almanac')` with the collection tools.
- Client and module follow Callsheet's (`references.md`). The module calls the API through `useAtriumIntegration('almanac')`, typed by the client's `paths`.

## Out of scope

- Atrium screens for writes beyond ingest and point: registering, editing, withdrawing, deleting or purging documents, importing eval sets, recording judgments, creating or retiring generations stay on the API, MCP and console.
- Publishing the client to npm; tagging any release (here or upstream).
- Changes to Tarmac, Stretch, Impex, Keen, Keystone or Cortex.

## Risks and open questions

- The constraints name releases that do not exist yet (S-01..S-03): Almanac installs only once Tarmac 0.3.0, Stretch 1.2.0, Impex 3.1.0 (or 4.0), Keen 4.0.0 and Keystone 4.0.0 are tagged, and Cortex's Keystone 4 release with them.
- Weighted `rrf` and a top-level linear normalizer need Elasticsearch 9.2 (unchanged from v0.1's doctor checks).
