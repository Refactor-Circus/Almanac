# Release Notes

## [Unreleased](https://github.com/Refactor-Circus/Almanac/compare/v0.1.1...HEAD)

### Added

- Keen's audit of Almanac is behind the `almanac.keen` feature, on by default: with Pennant the flag decides, without it `almanac.audit.enabled` (`ALMANAC_AUDIT_ENABLED`) does, as before.
- Every feature can be turned on and off with a [Laravel Pennant](https://laravel.com/docs/pennant) flag, `almanac.{feature}`, starting at its config switch. Without Pennant the config switches decide, as before. See "Features" in the README.
- Every action fires a failed event, `...FailedActionEvent`, when it throws. The exception still reaches the caller.
- With Spotlight installed, the events in `almanac.spotlight.events` are tracked for signed-in users, behind the `almanac.spotlight` feature (`ALMANAC_SPOTLIGHT_ENABLED`, on by default).

### Changed

- Requires `refactor-circus/keystone` and `refactor-circus/keen` `^4.1`.
- With Pennant installed, routes are always registered and answer 404 while their flag is off. Rebuild the route cache when upgrading. Without Pennant nothing changes.

## [v0.1.1](https://github.com/Refactor-Circus/Almanac/compare/v0.1.0...v0.1.1) - 2026-12-30

Released as v0.1.1, a patch release with no change for consumers.

### Changed

- Development tooling: the agent workflow plugin and its shared standards package are no longer dev dependencies (`require-dev`, the Composer repositories and plugins, CI, `.gitignore` and the agent hooks), and `AGENTS.md` points only at the package's own standards in `docs/agent/`.
- The old agent spec records under `docs/agent/specs/` are removed; git history keeps them.

## [v0.1.0](https://github.com/Refactor-Circus/Almanac/compare/main...v0.1.0) - 2026-12-21

Released as v0.1.0, the first release.

### Added

- Collections, owner types and taxonomies from config; documents with owners, terms, content versions and chunks; register, update, withdraw, delete and purge actions; owner resolvers (`config`, `model` or your own) and a replaceable publication rule.
- Visibility (`public`, `internal`, `restricted`) and opaque principals, applied as a pre-filter inside every retriever, and guest access behind `search.guests`.
- Ingest through Tarmac as Impex flows (`almanac:sync`, `almanac:ingest`, `almanac:index-document`, `almanac:sweep`, `almanac:prune`): structure-aware chunking with page and block grounding, a Markdown chunker for imported pages and directory collections, incremental writes keyed by content hash, inference warm-up, a safe URL fetcher, and resumable writes.
- Index generations behind an alias: create, backfill, compare, point (behind an eval gate) and retire; pipeline-drift refusal; synonym sets; `almanac:doctor`.
- Document search (lexical, semantic, hybrid RRF and linear modes, optional reranking, boosts, disjunctive facets, highlights) and passage retrieval for RAG (token budgets, per-document caps, citations to page and block), and reading a document's pages and chunks.
- Evaluation: JSONL and TREC sets, graded nDCG, recall, MRR, hit and judged metrics, TREC run import and export, a seeded paired randomisation test, human judging, and runs that back the alias gate.
- A JSON API with an OpenAPI document, MCP tools (with per-collection tools) and a resource template for cited pages and chunks, audited by Keen.
- Directory collections of Markdown files, Markdown export, and a guarded Dromedary source config.
- `Almanac::fakeSearchClient()`, an in-memory Elasticsearch stand-in for tests.
- `@refactor-circus/almanac-client`, a typed fetch client generated from `openapi.json` (`client/`).
- An Atrium module (`dist/atrium`, declared in `extra.atrium`).
- `almanac.keen.history.routes` and `almanac.keen.history.mcp` (`ALMANAC_KEEN_HISTORY_ROUTES`, `ALMANAC_KEEN_HISTORY_MCP`, both on by default): Almanac serves its own history route and MCP tool through Keen 4.
- Built on Keen `^4.0`, Keystone `^4.0`, Tarmac `^0.3` (`Tarmac::delete()` for purges, block heading levels for chunking), Stretch `^1.2` (its `RetrieverBuilder` for weighted `rrf`, `linear` and `text_similarity_reranker`; its client for alias targets and inference) Impex `^4.0` and, through Tarmac, Cortex `^4.0`.
