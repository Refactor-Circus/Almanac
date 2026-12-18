# References

Revision 2 (2026-12-18). The External section holds the primary sources behind the "Industry standards" section of shape.md. The legacy app and an earlier internal app are listed as requirement sources only.

**Checked on 2026-12-18:**
- **Read on 2026-12-18**, and the details quoted come from them:
  - the RRF, linear and text-similarity-reranker retriever pages;
  - the `semantic_text` page;
  - the chunking blog;
  - the 8.x retrievers examples and the forum thread (both through search results);
  - the DLS pages (through search results);
  - the MCP Tools page.
- **Not fetched in this revision.** These are cited from their known locations and need a link check before the spec is approved:
  - the other Elastic URLs (inference API, synonyms, language analyzers, collapse, aliases, ELSER and E5 pages, the chunking-strategies blog);
  - the papers;
  - OWASP;
  - the LangChain and Pinecone pages.

## External (primary sources)

### Elasticsearch

| Topic | Source | What we take from it |
|---|---|---|
| Retrievers API | https://www.elastic.co/docs/reference/elasticsearch/rest-apis/retrievers | Composable retrieval stages; `collapse` as a search option alongside a retriever |
| RRF retriever | https://www.elastic.co/docs/reference/elasticsearch/rest-apis/retrievers/rrf-retriever | `retrievers`, `rank_constant` (default 60, min 1), `rank_window_size` (default 10, ≥ `size`), `filter` applied to every child; weighted retrievers GA in 9.2; `query`/`fields` multi-field form GA in 9.1 |
| Reciprocal rank fusion | https://www.elastic.co/docs/reference/elasticsearch/rest-apis/reciprocal-rank-fusion | RRF only through retrievers (sub-search RRF is no longer supported) |
| Linear retriever | https://www.elastic.co/docs/reference/elasticsearch/rest-apis/retrievers/linear-retriever | Weighted sum with `minmax` or `l2_norm` (9.1) normalizers; the top-level `normalizer` default from 9.2 |
| Text similarity reranker | https://www.elastic.co/docs/reference/elasticsearch/rest-apis/retrievers/text-similarity-reranker-retriever | `retriever`, `field`, `inference_id` (default `.rerank-v1-elasticsearch`), `inference_text`, `rank_window_size` (default 10), `min_score`, `allow_rerank_failures` (beta 9.1-9.6), `chunk_rescorer` (GA 9.4) |
| Retrievers with collapse (8.x examples) | https://www.elastic.co/guide/en/elasticsearch/reference/8.x/retrievers-examples.html | `collapse` with `inner_hits` after an `rrf` retriever. To re-verify on 9.x (Q12) |
| inner_hits under an rrf child (forum) | https://discuss.elastic.co/t/using-inner-hits-in-knn-search-with-rrf/374086 | A `knn` child retriever rejected `inner_hits` (issue elastic/elasticsearch#121763). This is why the package collapses at the top level, not inside a child |
| `semantic_text` | https://www.elastic.co/docs/reference/elasticsearch/mapping-reference/semantic-text | GA in 9.0. Covers: <ul><li>`inference_id` is optional, but a default may change on upgrade, so name it explicitly;</li><li>`search_inference_id`;</li><li>`chunking_settings`;</li><li>`index_options`;</li><li>the `semantic` field type for images, audio, video and PDFs (preview in 9.5).</li></ul> |
| Chunking settings | https://www.elastic.co/search-labs/blog/semantic-text-chunking-index-options | `sentence` and `word` strategies (example: `max_chunk_size` 250, `sentence_overlap` 1), and `none` for pre-chunked input. Settings can be changed by a mapping update |
| Inference API | https://www.elastic.co/docs/api/doc/elasticsearch/group/endpoint-inference | Endpoints for ELSER, E5, Elastic Rerank and hosted services (OpenAI, Cohere, Amazon Bedrock, others); `POST _inference/{id}` with `timeout` |
| Synonyms API | https://www.elastic.co/docs/api/doc/elasticsearch/group/endpoint-synonyms | Synonym sets that a search-time `synonym_graph` filter with `updateable: true` can use, so sets change without a reindex |
| Language analyzers | https://www.elastic.co/docs/reference/text-analysis/analysis-lang-analyzer | Built-in per-language analyzers for `passage` and its subfields |
| Field collapsing | https://www.elastic.co/docs/reference/elasticsearch/rest-apis/collapse-search-results | `collapse` with `inner_hits` for grouping per document |
| Document- and field-level security | https://www.elastic.co/docs/deploy-manage/users-roles/cluster-or-deployment-auth/controlling-access-at-document-field-level | Role queries with templates over `_user` metadata. DLS is not applied when another role grants the same index without it, and it does not cover write APIs. Defence in depth only (D-017) |
| DLS for internal knowledge search | https://www.elastic.co/search-labs/blog/dls-internal-knowledge-search | ACL-aware search patterns, and the subscription note |
| Aliases | https://www.elastic.co/docs/manage-data/data-store/aliases | Atomic `_aliases` actions for generation swaps |

### Retrieval and evaluation literature

- **RRF.** G. V. Cormack, C. L. A. Clarke, S. Büttcher. "Reciprocal Rank Fusion outperforms Condorcet and individual Rank Learning Methods." SIGIR 2009. https://dl.acm.org/doi/10.1145/1571941.1572114. The formula `1/(k + rank)` with k = 60.
- **BEIR.** N. Thakur et al. "BEIR: A Heterogeneous Benchmark for Zero-shot Evaluation of Information Retrieval Models." NeurIPS 2021 Datasets and Benchmarks. https://arxiv.org/abs/2104.08663. BM25 is a robust zero-shot baseline; rerankers and hybrid approaches lead; nDCG@10 is the headline metric.
- **nDCG.** K. Järvelin, J. Kekäläinen. "Cumulated gain-based evaluation of IR techniques." ACM TOIS 20(4), 2002. https://dl.acm.org/doi/10.1145/582415.582418.
- **trec_eval** (the qrels and run formats). https://github.com/usnistgov/trec_eval.
- **ir_measures.** S. MacAvaney, C. Macdonald, I. Ounis. "Streamlining Evaluation with ir-measures." ECIR 2022. https://arxiv.org/abs/2111.13466. Standard measure names (`nDCG@10`, `R@100`, `RR@10`, `Success@k`).
- **Significance testing in IR.** M. D. Smucker, J. Allan, B. Carterette. "A Comparison of Statistical Significance Tests for Information Retrieval Evaluation." CIKM 2007. https://dl.acm.org/doi/10.1145/1321440.1321528. The paired randomisation test is recommended.
- **RAG.** P. Lewis et al. "Retrieval-Augmented Generation for Knowledge-Intensive NLP Tasks." NeurIPS 2020. https://arxiv.org/abs/2005.11401.
- **Contextual retrieval.** Anthropic, "Introducing Contextual Retrieval" (2024). https://www.anthropic.com/news/contextual-retrieval. Prepending chunk context; combining BM25 with embeddings; reranking. The source for D-015's prefix and L2.
- **Chunking guidance.**
  - Elastic Search Labs, "Chunking strategies for RAG": https://www.elastic.co/search-labs/blog/chunking-strategies-elasticsearch
  - Pinecone, "Chunking Strategies for LLM Applications": https://www.pinecone.io/learn/chunking-strategies/

  Both cover structure-aware chunking, overlap, and staying under the model window.
- **Parent-document (small-to-big) retrieval.** LangChain `ParentDocumentRetriever`: https://python.langchain.com/docs/how_to/parent_document_retriever/. The pattern behind `expand`.
- **ELSER and E5 input windows (512 tokens).**
  - ELSER: https://www.elastic.co/docs/explore-analyze/machine-learning/nlp/ml-nlp-elser
  - E5: https://www.elastic.co/docs/explore-analyze/machine-learning/nlp/ml-nlp-e5

### Protocols, security and formats

- **MCP specification 2025-06-18, Tools.** https://modelcontextprotocol.io/specification/2025-06-18/server/tools. Covers:
  - `outputSchema`, and `structuredContent` that must conform to it, plus a serialized text block;
  - `resource_link` and embedded resources;
  - annotations;
  - `isError` for execution errors;
  - servers MUST validate inputs, apply access controls, rate limit and sanitize outputs.
- **MCP Resources.** https://modelcontextprotocol.io/specification/2025-06-18/server/resources. Resource templates for page and chunk URIs.
- **OWASP Top 10 for LLM Applications 2025.** https://genai.owasp.org/llm-top-10/. LLM01 Prompt Injection (indirect, through retrieved documents); LLM08 Vector and Embedding Weaknesses (access control and leakage in RAG).
- **OWASP SSRF Prevention Cheat Sheet.** https://cheatsheetseries.owasp.org/cheatsheets/Server_Side_Request_Forgery_Prevention_Cheat_Sheet.html. Host allow-lists, re-validation on redirect, and blocking private ranges (`SafeFetcher`).
- **RFC 8118, PDF open parameters (`#page=N`).** https://www.rfc-editor.org/rfc/rfc8118.

## Suite packages (read-only, the packages workspace)

**Tarmac (`8f5b9d3f02e7`)**
- `README.md`. Parse blocks carry page, type, box and `grounding` (measured or estimated). Extract cites block refs (`p1-b3`) and checks `not_found_in_source`; this is the model for D-020's citation checks. The parsers are `vision`, `textract` and `data-automation`. Also "Not built yet" and "What is not verified".
- `composer.json`: Tarmac requires Cortex, Impex, Keen and Keystone.
- `config/tarmac.php`: `documents.max_bytes`, the `parsers`, `limits.poll_*`, and the strict `*.enabled` flags.
- `src/Domains/Parse/Contracts/Parser.php` (`begin`/`poll`), `Support/{ParsedDocument,PendingParse,ParsedBlock}.php`, `Services/MarkdownAssembler.php`, `Events/ParseSettledActionEvent.php`, `Flows/ParseDocumentFlow.php`.

**Stretch (`4fcb1d80ea14`)**
- `docs/hybrid-search.md`: top-level `knn()`, and `retriever()` with `standard`, `knn` and `rrf` (`rankWindowSize`, `rankConstant`, `options`).
- `src/Domains/Query/Builders/RetrieverBuilder.php`: `standard`, `knn`, `rrf` and `build`. There is no `textSimilarityReranker` and no `linear` (AC 93).
- `docs/synonyms.md`: `putSynonym`, `getSynonym` and `deleteSynonym` (AC 38).
- `src/Domains/Connection/Contracts/ClientContract.php`: `createIndex`, `indices`, `updateAliases`, `msearch`, `esql`. There is no inference-run call and no alias-target lookup (AC 92).

**Dromedary (`48b38cffc514`)**
- `README.md` (Sources, the "narrow client", `search-text`, Knowledge, "Not built yet"), `src/Domains/Analysis/Tools/SearchTextTool.php`, `src/Domains/Source/Services/EsqlGuard.php`, `src/Domains/Knowledge/*`.

**Other packages**
- **Cortex** `README.md`: suite packages' MCP servers are registered from Keystone's package registry, so no package requires Cortex for that.
- **Spotlight** `README.md`:
  - other packages' events are tracked by naming them in config;
  - guests are never tracked;
  - `Trackable` is for events a package owns.
- **Impex** `README.md`: `ResumableAction`, `batch()`, signals held before the wait, schedule by slug.
- **Showroom** `README.md`: owner types and chains, and assets under roles. Used only by the host app's resolver.
- **Atrium:** the spec layout example at `docs/agent/specs/2026-12-09-2222-atrium-v3-move-to-keystone-3-keen-3-and/`. Its D-002 is the `Keen::authorizeHistory` pattern.
- **Standards:** `standards/**` (see standards.md), especially `architecture/dependencies.md`.

## Requirement sources (not contracts)

**Parity sweep (the host app)**
- `docs/agent/product/parity/README.md`:
  - §2: Tarmac replaces DocumentParsing;
  - §3: "check Dromedary's Knowledge domain first";
  - §1: the Stretch plumbing row.
- `docs/agent/product/parity/04-catalog.md`: the Resource and DocumentParsing tables, and the Series row `series-instruction-discovery-tool`.
- `docs/agent/product/parity/checklist.md:150-154`.

**The legacy app.** These files show what the business needs. They are not to be reproduced. The mapping to the package is in host-glue.md §10.
- `app/Domains/Resource/**`:
  - `config.php`, with its tuned numbers and reasons;
  - `Support/PublishedResource.php`;
  - `Support/ResourceIndexMapping.php`;
  - `Support/ResourcePageWriter.php`;
  - `Support/ResourceMarkdownCache.php`;
  - `Support/AlmanacEval.php` and `Eval/eval.json`;
  - `Actions/*`, `Flows/*`, `Services/ElasticInferenceWarmer.php`;
  - `Mcp/Tools/AlmanacTool.php`.
- `app/Actions/Concerns/CollapsesRepositorySearch.php`.
- `app/Domains/Series/{Actions/SeriesInstructionDiscoveryAction.php,Mcp/Tools/SeriesInstructionDiscoveryTool.php}`.
- `app/Domains/DocumentParsing/**`: the LandingAI limits, the `dpt-2-latest` model and the async-job note.
- `app/Support/Flows/ResolveImportWindow.php`; `config/impex.php:93-151`; `config/stretch.php:66-80`.

**Requirements taken from mono:**
- collapse per document, with facets that ignore their own filter;
- a no-query listing of filter values;
- boost-not-filter for incomplete owner data;
- the expiry arm of the window;
- stand-aside runs;
- warm-up before writes;
- a `.writing`-style partial-write guarantee (now a database transaction);
- an eval gate on the alias.

**An earlier internal app (prior art, console-only).** `<earlier-app>/app/Actions/Resources/*`:
- `GetResourceCacheDirectory.php`: the cache layout that the host app's seed reads;
- `PurgeSupersededMarkdownPages.php`: the 0-based page files;
- `IsolateResourcePageErrors.php`: per-page error isolation.
