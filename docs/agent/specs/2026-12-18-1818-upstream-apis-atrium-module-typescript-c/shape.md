# Upstream APIs, Atrium module, TypeScript client, Keen 4 — Shaping Notes

Follow-up to `2026-12-18-1321-almanac-v0-1-document-library-with-hybri` (merged into this branch first). The owner asked for it directly (no ticket); no backwards compatibility is needed. Choices below were decided during build, pending owner review.

## Scope

1. **Purge through Tarmac's facade.** `PurgeDocumentAction` deletes Tarmac documents with `Tarmac::delete()` instead of Tarmac's internal `DeleteDocumentAction`; the ArchTest allow-list entry goes. The structured chunker takes the heading `level` Tarmac now reports on blocks.
2. **Stretch's new API replaces the in-package fallbacks.** `RetrieverBody` composes `rrf` (weighted or plain), `linear` (with a `Normalizer`) and `textSimilarityReranker` with Stretch's `RetrieverBuilder`; `StretchSearchClient` uses the client's `aliasTargets()` and `inference()`. Golden request-body tests follow the builder's output.
3. **Impex parked flows under `runSync`.** Tests no longer dodge `runSync` (`Flows::run`) for the index flow that parks on Tarmac's `parsed` signal or the ingest that sleeps behind an older run; a test proves the parked run comes back waiting and resumes once.
4. **Atrium module** (cut from v0.1 as B-16): library and collections, document detail (versions; chunks with page citations), search playground (modes, facets, citations), evals (runs) and generations (compare, point); dashboard widgets; WCAG 2.2 AA tests. Built into `dist/atrium` and declared in `extra.atrium`.
5. **TypeScript client** `@refactor-circus/almanac-client`, generated from `openapi.json`, with a staleness stamp checked by `composer test`; CI jobs for the client and the Atrium module.
6. **Keen 4.** `almanac.keen.history.routes` / `.mcp` (strict booleans, default `true`); `Keen::historyRoutes('almanac')` in Almanac's own API group; `Keen::historyTools('almanac')` in `AlmanacServer::createContext()`. Almanac calls no `redact()` (it registers no audit redaction), so there is nothing to move to `redactFor()`.
7. **No stray HTTP in tests.** `Http::preventStrayRequests()` in the test base (and after `rebootWith()`), beside the existing `FakeSearchClient`.
8. **Constraints.** `refactor-circus/keen ^4.0`, `keystone ^4.0`, `tarmac ^0.3`, `stretch ^1.2`, `impex ^3.1`.

## Decisions

- **S-01 Impex `^3.1`.** The parked-flow fix is unreleased on Impex's branch (alias `3.0.x-dev`, last tag v3.0.2). A floor below the fix would allow the bug the new test guards against, so the floor is the next minor. If Impex tags its Keen 4 adoption as 4.0, this becomes `^4.0`.
- **S-02 Stretch `^1.2`.** v1.1.0 is tagged (ES|QL); the retriever and inference API lands after it, so the next minor.
- **S-03 Tarmac stays `^0.3`.** Its branch alias is `0.2.x-dev`, but its unreleased changes since v0.2.0 are breaking in 0.x, so the release is 0.3.0.
- **S-04 Heading level, not `pageMarkdown()`.** The structured chunker reads Tarmac's block `level` when present and falls back to Markdown `#` marks for parsers that report none (vision, textract). `pageMarkdown()` is not used: Almanac chunks blocks (for their boxes and refs), and its page reads come from the access-scoped index, not from Tarmac.
- **S-05 RetrieverBody builds with Stretch directly.** It imports only `Stretch\Domains\Query` (the builder and `Normalizer`); the ArchTest lets it, and a second rule forbids it the client, facade and connection. An unknown `search.linear.normalizer` is a `ConfigurationException` instead of a cluster error.
- **S-06 History flags default `true`.** The owner asked for it; Almanac's API and MCP server sit behind `auth:api`, and the history was on under Keen 3. Logged in `standards-feedback.md` (architecture/configuration prefers opt-in).
- **S-07 Local linking.** Unmerged upstreams are linked through the gitignored `composer.local.json`; Keen as `4.0.0 as 3.99.0`, Keystone as `4.0.0 as 3.0.99` while siblings still require `^3`. Cortex is linked to its Keystone 4 branch (`Cortex--2026-12-18-1804-keystone-4-and-keen-4`), since Cortex 3.2 calls `McpHooks::toolsFor()`, which Keystone 4 removed. Stretch is copied (`symlink: false`): through a symlink Pest's security preset scanned Stretch's own source.
- **S-08 Atrium module scope** (see spec): six screens, three widgets, one search source; no settings panel. Destructive generation actions (retire) and document writes (register, update, delete, purge) stay API/MCP-only; the module reads, searches, ingests, points and compares.

## Context

- References: `references.md`.
- Product: `docs/agent/product/` is empty; the v0.1 spec's B-16 deferred the Atrium module and client to this follow-up.
- Visuals: none; the module follows Callsheet's Atrium module (Nuxt UI 4 via the Atrium SDK).

## Standards

- actions/actions-events — PurgeDocumentAction keeps its event pair around the facade call.
- architecture/configuration — new `keen.history` flags (strict booleans, env overrides, banner).
- architecture/container-bindings — Stretch stays behind the SearchClient adapter; only the body builder touches Stretch's query types.
- architecture/dependencies — Tarmac reached through its facade only; ArchTest allow-list shrinks.
- architecture/service-providers — history route loaded in Almanac's own API group.
- http/routes — the history route lives in the shared group (prefix, middleware, name prefix from config).
- testing/arch-tests — ArchTest rules for Tarmac and Stretch.
- testing/test-layers — surface tests stay wiring-only; behaviour tested at the action/flow.
