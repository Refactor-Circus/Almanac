# Almanac v0.1 — Shaping Notes

Converted from the approved draft spec, revision 2 (2026-12-18), at `<host-app>/docs/agent/product/parity/new-packages/resource-search/` (brief, shape, spec, references, standards, meta; `host-glue.md` is host work, not package work). The working name `resource-search` is replaced by **Almanac** throughout (Q1). The draft's text follows, renamed; the **Build decisions** below settle its open questions and record where the build departs from it. The legacy app and an earlier internal app are requirement sources only.

## Build decisions (decided during build, pending owner review)

The product owner delegated these. Each is recorded as decided during the build and pending owner review.

- **B-01 (Q1) Name: Almanac.** Package `refactor-circus/almanac`, namespace `RefactorCircus\Almanac`, config `config/almanac.php`, abilities `almanac.*`, route prefix `api/almanac`, MCP server `almanac`, resource URIs `almanac://…`, flow slugs `almanac:*`, env prefix `ALMANAC_`.
- **B-02 (Q2) One index family.** One alias (`almanac.index.alias`) holds every collection, filtered by the `collection` keyword. Per-collection families stay a later option.
- **B-03 (Q3) Hybrid RRF by default**, `rank_constant` 60, `rank_window` 50; the host tunes from its own eval.
- **B-04 (Q4) Dromedary sees public documents only, and no semantic field.** `Almanac::dromedarySource()` refuses (throws `DromedarySourceRefusedException`) while any configured collection can hold `internal` or `restricted` documents (`visibility_default` not `public`, or `allow_visibilities` wider than `['public']`), unless the host passes `assumeRestrictedKey: true` to say its Dromedary connection uses a DLS-restricted read key. It always hides `passage_semantic`, `principals` and `blocks`.
- **B-05 (Q6, Q8) Window, stand-aside and generation plumbing stay in Almanac** behind its own classes; extraction to Impex/Stretch waits for a second consumer.
- **B-06 (Q10) Reranking off by default.** It turns on only with `search.rerank.enabled` and a named `inference_id`; a request can turn it off, never on.
- **B-07 (Q11) Chunk defaults as drafted:** target 350, max 512, overlap 50 tokens, split at heading level ≤ 2. Tables split by row groups only when over `max_tokens`. A chunk-size ablation on the first judged set decides any change.
- **B-08 (Q13) Deterministic chunk context** (`"{title} › {section path}"`); model-written context is L2.
- **B-09 (Q14) Answer generation deferred** to a later version (L1). No Cortex dependency in v0.1.
- **B-10 (Q15) Opaque principal tokens** (`user:{morph}:{key}`, `role:{name}`, `team:…`) produced by a host-bindable `PrincipalResolver`; the package does not read Guardian. The DLS role descriptor command is offered for hosts that want per-audience keys.
- **B-11 (Q16) No package search log in v0.1.** The draft does not lean towards one: it leaves guest analytics to the host, and the search, retrieve and read events already carry `search_id`, counts, latency and (behind `search.events.include_query`) the query. A host that wants a zero-result log listens to them. Recorded as a follow-up.
- **B-12 (Q17) `search_id` threading** through search, retrieve and read events is the implicit-feedback signal in v0.1.
- **B-13 Tarmac upstream (AC 89–91).** The `landing-ai` parser and `Tarmac::adopt()` exist on Tarmac's unmerged job branch `ring-master/2026-12-18-1307-landingai-parser`. `composer.json` requires `refactor-circus/tarmac: ^0.3` (the release that will carry them); local development links the job worktree through the gitignored `composer.local.overrides.json` (`composer local:install`). Tarmac did **not** build AC 91 (heading levels, `ParseModel::pageMarkdown()`): Almanac's chunker derives heading levels from the Markdown `#` marks Tarmac keeps in block text, and treats a block of type `title` as a level-1 heading.
- **B-14 Tarmac poll defaults.** Tarmac polls a parse every 10 s, 90 times (15 minutes). A ~600-page LandingAI job can take longer; the README tells hosts to raise Tarmac's poll limits for large documents, and Almanac's own parse wait (`ingest.parse_wait`, 24 h) stays the outer bound.
- **B-15 Stretch upstream (AC 92–93).** No Stretch change. The in-package fallbacks ship: `StretchInferenceWarmer` calls the inference endpoint through the connection's native client; `AliasReader` reads alias targets through `indices()`/the native client; `RetrieverBody` builds `rrf` (weighted), `linear` and `text_similarity_reranker` bodies as arrays.
- **B-16 Scope cut: no Atrium module and no TypeScript client in v0.1.** AC 84 (the Atrium module) and the TypeScript-client half of AC 95 need a Node/pnpm build of the Atrium SDK that this build does not run; `extra.atrium` is not declared, so Atrium discovers nothing, and `atrium.enabled` is not added until the module exists. The OpenAPI document (`openapi.json` from Scramble) ships. Both are follow-ups.
- **B-17 PHPStan level 7**, as every suite sibling runs it (the draft's "max" is not the suite's setting).


## Revision 2 (2026-12-18)

**Why.** The product owner's direction: "Don't worry about full parity with the legacy app, improve where you can. Treat these as agnostic packages. Follow industry best standards and practices." Revision 1 was a faithful port of the legacy app's `Resource` domain: one index document per page, a pure semantic query, the legacy app's clamps and field names, and a golden-DSL test against the legacy app. Revision 2 treats the legacy app as a source of requirements and designs the package as a generic document library with RAG retrieval.

**What changed.**

| Area | Revision 1 | Revision 2 | Why |
|---|---|---|---|
| Framing | Port of the legacy app `Resource`, parity first (D-008) | Generic document library with hybrid search and RAG retrieval; the legacy app supplies requirements only | PO direction |
| Retrieval | A single `semantic` clause; hybrid RRF deferred (old Q3) | `hybrid` by default: BM25 and semantic fused by the `rrf` retriever. `lexical`, `semantic` and `linear` modes are also available (D-013) | Hybrid beats either alone on mixed corpora (BEIR; Elastic RRF docs). Part numbers and codes need lexical matching |
| Reranking | Out of scope | Optional `text_similarity_reranker` over any inference endpoint, off by default (D-014) | The standard second stage. Cost and latency make it opt-in |
| Index unit | One page, auto-chunked inside `semantic_text` | Structure-aware chunks built by the package from Tarmac blocks, with section path, page span and block refs; `chunking_settings.strategy: none` (D-015) | What is embedded is exactly what is cited, and tables and headings are respected |
| Storage of parsed text | A Markdown page cache on a disk, with an earlier internal app's layout contract | The `document_chunks` table is the source of truth. The disk cache and `CacheLayout` are removed (D-016) | Backfill, citations, judgments and incremental writes all key on chunks. The earlier internal app's layout is host glue |
| Incremental ingest | Delete-by-query, then rewrite every page | Chunk keys carry a content hash, so only changed chunks are written (AC 27) | Inference is the dominant cost |
| Access control | `visibility`: public or internal | `public`, `internal` or `restricted` plus principals, enforced as a pre-filter by one `ScopedQuery`. An optional DLS role descriptor (D-017) | ACL-aware RAG. Post-filters leak through facets and rank windows |
| Facets | `post_filter` plus sampled aggregations in one request | Disjunctive facets in a second `msearch` body (D-018) | Retrievers and `post_filter` do not compose cleanly. This keeps facets independent of ranking |
| Agent API | One search tool plus per-collection aliases | `retrieve-passages-tool` (top-k, token budget, per-document cap, expansion), `search-documents-tool` and `read-document-tool`. MCP `structuredContent` with `outputSchema` and `resource_link`s (D-019) | Agents need passages and citations, not documents |
| Answer generation | Not considered | Decided: later (L1), with citation enforcement designed now (D-020) | v0.1 ships retrieval. Agents already generate |
| Evaluation | Hit@5 and MRR@10 on the legacy app `eval.json`; a golden DSL against the legacy app | Graded judgments. nDCG@10 (primary), Recall@k, MRR@10, Hit@k and judged@k. JSONL and TREC formats, pooled judging, paired comparison, and an eval-gated alias swap (D-021) | Standard IR evaluation, interoperable with `trec_eval` and `ir_measures` |
| Models | ELSER through one named endpoint | Inference endpoints are config: sparse or dense (ELSER, E5, OpenAI, Cohere, Bedrock through the ES inference API), plus `search_inference_id`. Any change means a new generation (D-022) | Model choice is the host's. Mixing embeddings across generations breaks ranking |
| Dependencies | Optional integrations guarded by `class_exists` | `require` the siblings the code calls. No guards, `{package}.{integration}.enabled` flags, and the Showroom resolver moves to the host (D-023) | The dependency standard |
| Query handling | None | Preprocessor hooks, search-time synonym sets, language analyzers and an `.exact` subfield (D-024) | Query understanding and multilingual corpora |
| Lifecycle of data | Soft delete and withdraw | A retention flow, `PurgeDocumentAction` across every generation, an optional `Redactor` and a query-logging banner (D-025) | Deletion, erasure and PII |
| Host specifics | Spread through the spec: the legacy app filenames as slugs, vendor and series, the eval import, the earlier internal app's cutover | Moved to host-glue.md | An agnostic package |

**Removed:**
- the golden-DSL-versus-legacy test;
- the claim that "MRR 0.833 carries over";
- The legacy app's `file_score` and `files` field names;
- the `CacheLayout` contract;
- the `--key-field=filename` special case (now a generic `--key-field`);
- the `class_exists` guards;
- the Showroom resolver and asset source (now host glue).

## Scope

This is a generic Laravel package for a library of documents and its retrieval, released as v0.1.0. It closes the Resource, DocumentParsing and `series-instruction-discovery-tool` rows of 04-catalog.md for the host app through configuration (host-glue.md), not through mono-specific code.

### In

- **A document register**: collection, slug, source (URL, disk path, Tarmac document or inline pages), public URL, status, visibility and principals, effective and expiry dates, language, typed owners, taxonomy terms, an external id for host sync, content versions and chunks.
- **Host sync** through a `DocumentSource` contract and the `almanac:sync` flow.
- **Ingest through Tarmac**:
  - safe fetching;
  - the parse as Tarmac's own Impex run, with a held signal;
  - structure-aware chunking, optional redaction and chunk storage;
  - incremental, resumable writes and warm-up;
  - stand-aside, an incremental window with the expiry arm, and a weekly sweep;
  - retention and purge.
- **The index lifecycle**: dated generations, a strict mapping and pipeline hash, dual writes, a backfill from stored chunks, compare, an eval-gated alias swap, retire, and a cluster doctor.
- **Retrieval**:
  - document search (collapsed, faceted, highlighted);
  - passage retrieval for RAG (budgeted, diversified, expandable);
  - reading by chunk, page or section;
  - hybrid, lexical, semantic and linear modes, and optional reranking;
  - boosts, preprocessors, synonyms and language analyzers;
  - access scoping on every path.
- **Surfaces**: actions, an HTTP API with OpenAPI and a TypeScript client, MCP tools and resources, per-collection tools, an Atrium module, Cortex exposure and a Dromedary source helper.
- **Directory collections** (Markdown under a disk prefix) and a Markdown export.
- **Evaluation**: judged sets, standard metrics, TREC import and export, ablations, paired comparison, pooled judging, the alias gate, and events for online signals.

### Out

- **Parsing and OCR.** These are Tarmac's. A LandingAI parser and store-by-path are Tarmac upstream work (spec AC 89-91).
- **Answer generation** in v0.1 (L1, D-020).
- **Field extraction** (Tarmac Extract) and **analytics** (Dromedary, Spotlight).
- **Uploading files through this package's API.** Callers register a URL, a disk path, a Tarmac document or pages. Tarmac has an upload API.
- **Learning-to-rank and click models** (L5).
- **Any host rule**: what is published, CDN URLs, vendor and series owners, the legacy app tool names, the earlier internal app's cutover. See host-glue.md.

## Industry standards

The design follows these practices. Sources are in references.md (§ External).

- **Hybrid retrieval with rank fusion.**
  - Lexical BM25 and semantic retrieval complement each other. BM25 is a strong zero-shot baseline and wins on exact terms (codes, part numbers). Dense and learned-sparse models win on paraphrase (BEIR, Thakur et al. 2021).
  - Reciprocal rank fusion merges ranked lists without calibrating their scores: `score = Σ 1/(k + rank)`, with k = 60 (Cormack, Clarke and Büttcher 2009).
  - Elasticsearch implements it as the `rrf` retriever, with `rank_window_size`, `rank_constant` and a `filter` applied to every child retriever.
  - The `linear` retriever with `minmax` normalisation is the alternative when evaluation favours it.
- **Two-stage ranking.**
  - A cheap first stage gives recall. A cross-encoder reranker over the top window gives precision, through Elasticsearch's `text_similarity_reranker` retriever and the inference API (Elastic Rerank, Cohere, others).
  - Recall@window is measured separately, because it bounds what reranking can reach.
- **Chunking.**
  - Chunk on document structure (headings, tables, figures, pages), not on fixed windows.
  - Keep tables whole, or split them by rows with the header repeated.
  - Add a small overlap within a section.
  - Stay below the embedding model's input window, so nothing is silently truncated. ELSER and E5 read 512 tokens.
  - Prepend a short context (title and section path). This is the deterministic form of contextual retrieval.
  - Retrieve small chunks and return their parent context ("small-to-big" or parent-document retrieval).
  - `semantic_text` can turn its own chunking off (`strategy: none`) for pre-chunked input.
- **Grounding and citation.**
  - Every passage carries a stable id, a page span, a section path, and the parsed blocks (with boxes) it came from, so a citation can be checked against the source. Tarmac's own extraction grounding follows the same idea.
  - Page links use the PDF open-parameters fragment (`#page=N`, RFC 8118).
- **Metadata filtering and faceting.** Filters are pre-filters applied inside the retrievers, so both the lexical and the semantic candidate sets are restricted before ranking. Facets use disjunctive (multi-select) counting.
- **Access control in RAG.**
  - Authorisation is enforced at retrieval time, before ranking, in one place, on every path including facets and evaluation (OWASP Top 10 for LLM Applications 2025, LLM08 "Vector and Embedding Weaknesses").
  - Elasticsearch document-level security (role queries) is available as defence in depth when each audience has its own key.
- **Retrieved content is untrusted.** Indirect prompt injection through documents is OWASP LLM01. Retrieved text is returned as data, never as instructions, and is stripped of invisible characters.
- **MCP tool design** (MCP specification 2025-06-18):
  - tools declare an `outputSchema` and return conforming `structuredContent` plus a text block;
  - tools are annotated `readOnlyHint` or `destructiveHint`;
  - related documents are returned as `resource_link`s backed by a resource template;
  - tool-execution errors use `isError: true`.
- **Offline evaluation.**
  - Graded relevance judgments (qrels), with nDCG@10 as the headline metric (BEIR), plus Recall@k, MRR@k and Hit@k.
  - TREC run and qrels formats, so results can be checked with `trec_eval` or `ir_measures`.
  - Pooled judging of new systems' top results (TREC practice).
  - Paired per-query comparison with a randomisation test.
  - A regression gate before a production change (the alias swap).
- **Index lifecycle.** Immutable, dated index generations behind an alias, with atomic alias swaps. Any mapping, analyzer, chunker or model change means a new generation (Elasticsearch aliases; "reindex, don't mutate").
- **Ingestion hygiene.** Content hashing for versions and chunk identity, idempotent runs, incremental writes, tombstones for removed sources, retention and erasure, and SSRF-safe fetching (OWASP SSRF Prevention Cheat Sheet).

## Decisions

- **D-001: Dromedary does not replace this package. It is an integration.** Unchanged in substance.
  - Dromedary is an asynchronous analyst agent over existing indices. Its Elasticsearch engine reaches only `_field_caps` and `_query`, so it ingests, chunks and embeds nothing. ES|QL has no `collapse`, no disjunctive facets and no retrievers.
  - Its `Knowledge` domain is a keyword-ranked prompt store, not a document index.
  - Dromedary is a useful second reader of our index (counts, coverage, freshness), through `dromedarySource()` (AC 86).
  - Dromedary bypasses the package's access scope. So the helper hides `principals` and the semantic field, and its banner restricts it to public-only aliases or DLS-restricted keys (Q4).
- **D-002: Collections are config. Documents are data.**
  - A collection fixes the mapping fields, languages, parser, chunker overrides, synonyms, what may be published, and the default visibility. Nothing in the API can add one.
  - One index family (one alias) holds every collection, filtered by `collection` (Q2).
- **D-003: Build on Tarmac. LandingAI goes into Tarmac.**
  - Tarmac gives parsing as an Impex run, blocks with page, type, box and grounding, `MarkdownAssembler`, `ParseSettledActionEvent` and fakes.
  - A Tarmac `landing-ai` parser (sync for small files, async parse jobs for large ones) is a prerequisite (AC 89), at the product owner's request. `textract`, `vision` and `data-automation` remain available per collection.
  - Changing a collection's parser means a re-parse into a new generation plus an eval, never an in-place change.
- **D-004: A version is the content, not the row.**
  - The version key is the file's sha256 when the package can read it, else the host's change stamp. Metadata edits do not create versions.
  - Revision 2: the earlier internal app's cache-layout contract is gone. Reading a foreign cache is a host import through `ImportDocumentPagesAction`.
- **D-005: Owners are typed references, not morphs.**
  - `document_owners` stores (`owner_type`, `owner_key`, `label`).
  - Each owner type declares a resolver, its index field and tool parameter, and its search `mode`: `filter` (restricts) or `boost` (adds score, never excludes).
  - Boost mode exists because owner metadata is often incomplete, and filtering on an incomplete field hides relevant documents.
  - Revision 2: the package ships `config` and `model` resolvers. A Showroom resolver is host glue (D-023).
- **D-006: Dual-write generations. The lifecycle lives here, and Stretch gains small calls.**
  - The writer writes to the live generation and every building one, so a backfill plus dual writes lose nothing at the swap.
  - Stretch lacks an inference call, alias-target listing and three retriever builders (AC 92-93). The package builds arrays until they land.
- **D-007: Resumability is split by owner.**
  - Tarmac makes parsing resumable. This package makes writes resumable (`WriteDocumentChunksAction`, cursor `{next ordinal}:{version_key}`).
  - The per-document run exists because an Impex `batch()` item cannot wait on a signal.
- **D-008: Superseded by D-013.** Revision 1 said "Port the legacy app's retrieval semantics exactly before improving them." Retrieval is now designed to current practice and judged by evaluation on the host's own sets, not by equality with the legacy app's query body.
- **D-009: Superseded by D-017.** Revision 1 made visibility a first-class filter.
- **D-010: Keen audits writes, not searches.** Searches and reads fire events for analytics (Spotlight or the host). Auditing every agent query would swamp Keen and put query text in an audit log.
- **D-011: Superseded.** The earlier internal app's cutover runbook is host-only and lives in host-glue.md §6. The package keeps one generic guard: `PointAliasAction` refuses when the alias name is a concrete index.
- **D-012: The slug is a document's stable public id, and the chunk key is a passage's.** Results, citations and document-level judgments use the slug (models/stored-identifiers). The host chooses slugs; the host app's rule is in host-glue.md §4.
- **D-013: Hybrid retrieval by default.**
  - `search.mode` is `hybrid`: an `rrf` retriever over two children:
    - a BM25 `multi_match` on the title, the section path, the passage, an `.exact` code-friendly subfield, and the language subfields;
    - a `semantic` query on `passage_semantic`.
  - `lexical`, `semantic` and `linear` are available per request and per eval run, so a host can prove its choice on its own judged set.
  - All restricting filters sit in the retriever `filter`. Boost owners add `should` clauses to both children.
- **D-014: Reranking is optional and off by default.**
  - When on, the first stage is wrapped in `text_similarity_reranker` over `passage`, with a configured inference endpoint and window (default 50).
  - It is off by default because it adds a model call per query (latency and cost), and its value depends on the corpus. The eval harness compares rerank on and off.
- **D-015: The package owns chunking. Chunks are the index unit.**
  - `StructuredChunker` builds chunks from Tarmac blocks along headings, tables, figures and pages. Its targets are 350 tokens, with a maximum of 512 and an overlap of 50 within a section, all from config.
  - The semantic field uses `chunking_settings.strategy: none`, so the embedded text and the cited text are the same string.
  - Each chunk has a deterministic contextual prefix (title and section path). Model-written context is later (L2).
  - Results return the best chunks. `expand` returns the neighbours or the whole section (parent-document retrieval).
- **D-016: `document_chunks` is the source of truth. There is no disk page cache.**
  - Chunks in the database serve backfills (no re-parse), citations and reads (no cluster round trip for neighbours), chunk-level judgments, and incremental writes.
  - The chunk key embeds the content hash, so identical content keeps its key across re-ingests.
  - The cost is storing the text once more, in the database. That is accepted.
- **D-017: Access control is a pre-filter built in one place.**
  - Documents are `public`, `internal` or `restricted` (with principal tokens).
  - `AccessScope` and `PrincipalResolver` turn the actor into a filter. `ScopedQuery` is the only builder of request filters, and every path uses it, including facets, listings, reads, collection tools and eval runs.
  - The alternative, Elasticsearch document-level security, is offered only as defence in depth (a role descriptor per audience). The app's users are not Elasticsearch users, DLS needs a per-user or per-audience credential, and it depends on the cluster's subscription (Q15).
- **D-018: Facets are a separate aggregation request.**
  - Facet counts are computed in a second `msearch` body over the access-filtered candidate set (lexical matches plus a semantic sample). Each facet excludes its own filter.
  - This keeps facets correct whatever the ranking mode (retrievers, reranking), and avoids depending on how `post_filter` behaves under retrievers.
- **D-019: Two retrieval levels for two callers.**
  - `SearchDocumentsAction` answers "which documents?" (collapsed, faceted).
  - `RetrievePassagesAction` answers "what evidence?" for RAG: flat top-k passages, a per-document cap for source diversity, a token budget, expansion, and an optional pre-formatted `context` with numbered markers and a source list.
  - The MCP tools return `structuredContent` with an `outputSchema`, `resource_link`s to pages, and `isError` results an agent can act on.
- **D-020: Answer generation comes later, not in v0.1.**
  - Agents that call the MCP tools already generate their own answers. The package's job in v0.1 is retrieval they can cite.
  - The answer endpoint (L1) is designed now, so that the retrieval contract supports citation enforcement: stable chunk keys, `[n]` markers and verbatim text. The rules:
    - every marker must exist;
    - factual sentences must cite;
    - quotes must appear in the cited passage.

    Otherwise the answer falls back to "the library does not say" plus the passages.
  - It will run through a Cortex concrete agent, and Cortex joins `require` when it is built.
- **D-021: Evaluation uses standard IR practice and gates the alias.**
  - Judged sets with graded relevance, at document or chunk level.
  - nDCG@10 is primary, with Recall@window, MRR@10, Hit@k, judged@k and latency.
  - JSONL and TREC formats, pooled judging, and ablations by mode and rerank.
  - A paired comparison with a randomisation test, reported but not gated on.
  - The alias gate compares the primary metric with the live generation's, with a tolerance and an optional cap on regressed queries.
- **D-022: Models are config. Any model change is a new generation.**
  - The semantic field names an inference endpoint (`inference_id`, and optionally `search_inference_id`), which the host creates through the Elasticsearch inference API. It can be ELSER (sparse), E5 or multilingual E5 (dense), or a hosted service (OpenAI, Cohere, Amazon Bedrock, others).
  - The reranker is another endpoint.
  - The pipeline hash includes them, so the writer refuses to mix embeddings in one generation.
- **D-023: Dependencies follow the standard.**
  - The package `require`s the packages whose classes it calls: Keystone, Keen, Impex, Tarmac, Stretch and `laravel/mcp`.
  - Cortex, Atrium, Dromedary and Spotlight need no `require`:
    - Cortex and Atrium discover the package;
    - the Dromedary helper returns an array;
    - the host points Spotlight at the package's events by name.
  - Owner resolution against another package (Showroom) is a host binding.
  - There are no `class_exists` guards. Every surface has a strict `almanac.{integration}.enabled` flag. There is no feature-flag package.
- **D-024: Query understanding is a hook, not a model.**
  - An ordered list of `QueryPreprocessor`s may rewrite the query, add filters or boosts, or change the mode. The result reports the `interpreted` request.
  - Synonyms are search-time `synonym_graph` filters on Elasticsearch synonym sets, which can be updated without a reindex.
  - Each collection declares its languages, and each maps to a built-in language analyzer. A multilingual collection should use a multilingual embedding endpoint.
- **D-025: Deletion, retention and erasure are explicit.**
  - Withdraw and delete remove index entries synchronously.
  - A prune flow deletes trashed documents and superseded versions after their retention period.
  - `PurgeDocumentAction` erases a document from every generation, from the database and, optionally, from Tarmac. It audits the purge without content.
  - A `Redactor` hook runs before storage for collections that need it.
  - Whether query text goes into events is a documented, switchable choice.

## Open questions

- **Q1. The name.** Suite names are short nouns. The package is now a generic document library and RAG retriever. The candidates:
  1. **Almanac**, the recommendation;
  2. **Lantern**;
  3. **Prompter**.

  Avoid **Folio** (`laravel/folio`) and **Codex**. The spec uses `almanac` until this is decided.
- **Q2. One index family or one per collection?** One alias is simpler. Per-collection families would allow different inference endpoints or analyzers per collection without a joint generation. Proposed: one family in v0.1, with language subfields for collections in different languages.
- **Q3. Resolved in revision 2:** hybrid is the default (D-013). The follow-up is to set, per host from its own eval:
  - RRF or linear as the default fusion;
  - the RRF `rank_constant` and weights.
- **Q4. Dromedary and access.** Dromedary bypasses `ScopedQuery`. Is "a public-only alias or a DLS key" enough? Or should `dromedarySource()` refuse when any collection on the alias allows `internal` or `restricted`?
- **Q5. Resolved.** With package-built chunks, the passage is the evidence. Highlights are lexical (`unified`) and opt-in.
- **Q6. Should `ImportWindow` and `StandsAsideFromOlderRuns` move to Impex** (as `Flow::window()` and `->exclusive()`)? Every scheduled import needs them.
- **Q7. Moved to host-glue.md** (the source of truth after core sunset).
- **Q8. Lift the generation plumbing into Stretch?** Proposed: build it here behind `Index\Contracts`, then extract it when a second consumer lands.
- **Q9. Moved to host-glue.md** (the parser choice for the host app).
- **Q10. The reranker default.**
  - Ship reranking off (proposed), or on whenever an endpoint is configured?
  - Which endpoint to document first: Elastic Rerank, or Cohere Rerank through the inference API?
  - Either way, it needs latency numbers at a window of 50.
- **Q11. Chunk sizes.** The defaults of 350, 512 and 50 tokens are common practice, not measured. Price books are table-heavy: should tables be chunked by row groups with a smaller target? Decide from a chunk-size ablation on the first judged set.
- **Q12. Cluster behaviour to verify on 9.x**, through the doctor and the `@group cluster` suite. The minimum version may move from 9.1.
  - `collapse` with `inner_hits` under an `rrf` retriever and under a `text_similarity_reranker` retriever;
  - `rrf.filter` and weighted `rrf`;
  - `semantic_text` with `chunking_settings.strategy: none` and `copy_to`;
  - whether a partial `update` that does not touch `passage` re-runs inference;
  - whether `allow_rerank_failures` is available.
- **Q13. Deterministic or model-written chunk context?** v0.1 uses the title and section path. Model-written context (L2) improves retrieval in published results, but costs a model call per chunk at ingest.
- **Q14. Answer generation (L1).**
  - Confirm that it waits for v0.2.
  - Does it belong in this package, or in a Cortex agent that calls `retrieve-passages-tool`?
- **Q15. Principals.**
  - Are opaque tokens (`user:…`, `role:…`, `team:…`) with a host `PrincipalResolver` enough, or should the package read Guardian roles directly?
  - Does any host want DLS keys per audience, and does it have the subscription for them?
- **Q16. Guest analytics.** Spotlight never tracks guests, and most agent traffic may be anonymous. Should the package keep its own minimal `search_log` for zero-result and latency monitoring (sampled, with the query hashed or truncated, retention-bounded)? Or should that be left to the host?
- **Q17. Implicit feedback for agents.** Agents do not click.
  - Are "retrieved then read" and "retrieved then cited" (L1) the right signals?
  - Is threading `search_id` through enough?

## Context

- **Visuals:** none.
- **References:** references.md.
- **Product alignment:** this is a parity-sweep "new generic package" candidate (README §3). Revision 2 follows the PO's "agnostic packages, industry practice" direction.

## Standards applied

See standards.md. The main ones:
- architecture/domain-modules, naming, configuration, dependencies, container-bindings, service-providers, public-api;
- models/models, migrations, lifecycle-events, stored-identifiers;
- data/data-objects, value-objects;
- actions/actions-events, domain-guards;
- http/routes, request-persist, resources, authorization;
- errors/exceptions;
- testing/test-layers, arch-tests.

Standards retrospective (2026-12-18): no changes to the shared standards. This package cannot edit them; `ringside propose` is the route for that. Two deviations are logged in `docs/agent/standards-feedback.md`, and one spec-level deviation is logged alongside them:
- `testing/arch-tests`: a file-only action is exempt from the transaction rule. Candidate standard change: the Keystone helper should skip `Filesystem` calls.
- `architecture/dependencies`: Tarmac's internal delete action and its fake-parser types are reached directly.
- AC 65: MCP validation errors are `isError` results, not protocol errors.
