# Release Notes

## [Unreleased](https://github.com/Refactor-Circus/Almanac/compare/v0.1.0...HEAD)

To be released as v0.1.0, the first release.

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
