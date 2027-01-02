<?php

declare(strict_types=1);
use RefactorCircus\Almanac\Domains\Document\Events\DocumentDeletedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentRegisteredActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentUpdatedActionEvent;
use RefactorCircus\Almanac\Domains\Document\Events\DocumentWithdrawnActionEvent;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentChunkModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentOwnerModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentTermModel;
use RefactorCircus\Almanac\Domains\Document\Models\DocumentVersionModel;
use RefactorCircus\Almanac\Domains\Document\Policies\DocumentChunkPolicy;
use RefactorCircus\Almanac\Domains\Document\Policies\DocumentOwnerPolicy;
use RefactorCircus\Almanac\Domains\Document\Policies\DocumentPolicy;
use RefactorCircus\Almanac\Domains\Document\Policies\DocumentTermPolicy;
use RefactorCircus\Almanac\Domains\Document\Policies\DocumentVersionPolicy;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalRanActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\EvalSetImportedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Events\JudgmentsRecordedActionEvent;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalJudgmentModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalQueryModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalRunModel;
use RefactorCircus\Almanac\Domains\Eval\Models\EvalSetModel;
use RefactorCircus\Almanac\Domains\Eval\Policies\EvalJudgmentPolicy;
use RefactorCircus\Almanac\Domains\Eval\Policies\EvalQueryPolicy;
use RefactorCircus\Almanac\Domains\Eval\Policies\EvalRunPolicy;
use RefactorCircus\Almanac\Domains\Eval\Policies\EvalSetPolicy;
use RefactorCircus\Almanac\Domains\Index\Events\AliasPointedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationCreatedActionEvent;
use RefactorCircus\Almanac\Domains\Index\Events\GenerationRetiredActionEvent;
use RefactorCircus\Almanac\Domains\Index\Models\IndexGenerationModel;
use RefactorCircus\Almanac\Domains\Index\Policies\IndexGenerationPolicy;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentPagesImportedActionEvent;
use RefactorCircus\Almanac\Domains\Ingest\Events\DocumentPurgedActionEvent;
use RefactorCircus\Almanac\Domains\Library\Events\MarkdownExportedActionEvent;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentReadActionEvent;
use RefactorCircus\Almanac\Domains\Search\Events\DocumentsSearchedActionEvent;
use RefactorCircus\Almanac\Domains\Search\Events\PassagesRetrievedActionEvent;
use RefactorCircus\Almanac\Domains\Search\Preprocessors\ExtractQuotedPhrases;
use RefactorCircus\Almanac\Domains\Search\Preprocessors\TrimAndNormalize;

return [

    /*
    |--------------------------------------------------------------------------
    | Collections
    |--------------------------------------------------------------------------
    |
    | A collection is a named library of documents, defined here and never in
    | the database: nothing in the API can add one. Every collection lives in
    | the one index family below, filtered by its key. None by default.
    |
    | Each collection, by key:
    |
    |   kind:               `documents` (registered by the host or a source)
    |                       or `directory` (every Markdown file under
    |                       `disk`/`prefix`, see below).
    |   label:              Shown to people and agents.
    |   languages:          BCP 47 primary tags; the first is the default. Each
    |                       maps to Elasticsearch's built-in language analyzer
    |                       (en => english, fr => french, …). A multilingual
    |                       collection should use a multilingual embedding
    |                       endpoint (index.inference.semantic.id).
    |   owner_types:        Keys of `owners` that documents here may carry.
    |   taxonomies:         Keys of `taxonomies` that documents here may carry.
    |   publishable_types:  An allow-list on the `type` taxonomy; [] means any.
    |   mimes:              MIME types that may be published; [] means any.
    |   visibility_default: public, internal or restricted.
    |   allow_visibilities: The visibilities documents here may have.
    |   parser:             The Tarmac parser for this collection (null uses
    |                       ingest.parser). Changing it means a re-parse into
    |                       a new generation, never an in-place change.
    |   chunker:            Overrides of `chunking` for this collection.
    |   synonyms:           An Elasticsearch synonym set id applied at search
    |                       time (almanac:synonyms:put loads one).
    |   redact:             Pass every chunk through the bound Redactor before
    |                       it is stored or indexed. Boot fails while no
    |                       Redactor is bound.
    |   fetch:              ['allowed_hosts' => [...]] for URL sources; falls
    |                       back to fetch.allowed_hosts.
    |   disk, prefix:       For a directory collection.
    |   tool:               An extra read-only MCP tool fixed to this
    |                       collection: name, title, description, kind
    |                       (search or retrieve) and `parameters` renames.
    |
    | SECURITY: visibility decides who reads a document. `public` documents
    | are readable by every caller allowed to search, and by guests when
    | search.guests is on.
    |
    */

    'collections' => [],

    /*
    |--------------------------------------------------------------------------
    | Owners and taxonomies
    |--------------------------------------------------------------------------
    |
    | Owners are typed references to the host's records (a manufacturer, a
    | product line), stored as (type, key, label), never as morphs. Each type:
    |
    |   resolver:        `config` (the key is the label), `model` (an Eloquent
    |                    model: `model`, `key_column`, `label_attribute`), or
    |                    a class implementing Document\Contracts\OwnerResolver.
    |   field:           The index field (text with .keyword).
    |   parameter:       The tool and API parameter name.
    |   mode:            `filter` (restricts results) or `boost` (adds score
    |                    and never excludes, for owner data that may be
    |                    incomplete).
    |   label:           Shown in facets.
    |
    | Taxonomies are free terms (a document type, a topic): field, parameter,
    | mode and label, as owners. Adding or removing a type changes the index
    | mapping, so it needs a new generation.
    |
    */

    'owners' => [],

    'taxonomies' => [],

    /*
    |--------------------------------------------------------------------------
    | Sources
    |--------------------------------------------------------------------------
    |
    | Classes implementing Ingest\Contracts\DocumentSource. The almanac:sync
    | flow streams documents from each and withdraws the ones a source says
    | are gone. None by default.
    |
    */

    'sources' => [],

    /*
    |--------------------------------------------------------------------------
    | Ingest
    |--------------------------------------------------------------------------
    |
    | How documents are parsed (through Tarmac), chunked and written.
    |
    | parser:                The default Tarmac parser (ALMANAC_PARSER; null
    |                        uses tarmac.parser). Each parse costs what the
    |                        parser charges per page.
    | parse_wait:            Seconds an index run waits for Tarmac to settle
    |                        a parse before it fails the version (24 h). Raise
    |                        Tarmac's own poll limits (tarmac.limits) for very
    |                        large documents: its defaults poll every 10 s,
    |                        90 times.
    | chunk:                 Documents per batch chunk of the ingest flow.
    | allow_failures:        The share of failed items a batch tolerates.
    | tries:                 Attempts per batch item.
    | bulk_size:             Chunks per bulk write. Inference runs inside the
    |                        bulk request; larger bulks time out under load.
    | resume_margin_seconds: A resumable write yields when fewer seconds than
    |                        this remain before the queue timeout.
    | large_document_chunks: Documents with more chunks than this write in
    |                        their own run instead of inside the batch item.
    |
    */

    'ingest' => [
        'parser' => env('ALMANAC_PARSER'),
        'parse_wait' => 86400,
        'chunk' => 50,
        'allow_failures' => 0.02,
        'tries' => 2,
        'bulk_size' => 10,
        'resume_margin_seconds' => 30,
        'large_document_chunks' => 200,
    ],

    /*
    |--------------------------------------------------------------------------
    | Chunking
    |--------------------------------------------------------------------------
    |
    | Chunks are built on document structure (headings, tables, figures,
    | pages). Sizes are in tokens, as counted by `token_estimator`.
    |
    | target_tokens:   The size a run of text is packed to (350).
    | max_tokens:      Never exceeded (512); must stay at or below the
    |                  embedding endpoint's input window
    |                  (index.inference.semantic.max_input_tokens), or text
    |                  would be truncated silently.
    | overlap_tokens:  Overlap between consecutive text chunks of one section.
    | split_level:     A heading of this level or above starts a new chunk.
    | token_estimator: A class implementing Ingest\Contracts\TokenEstimator.
    |
    | Any change here changes the chunker hash, and so needs a new generation.
    |
    */

    'chunking' => [
        'target_tokens' => 350,
        'max_tokens' => 512,
        'overlap_tokens' => 50,
        'split_level' => 2,
        'token_estimator' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Fetching
    |--------------------------------------------------------------------------
    |
    | URL sources are fetched only over https, from these hosts, after DNS
    | resolution refuses private, loopback and link-local addresses, with the
    | host re-checked on every redirect (at most 3).
    |
    | allowed_hosts: Hosts that may be fetched; empty (the default) fetches
    |                nothing.
    | max_bytes:     The largest file fetched.
    | timeout:       Seconds per request.
    |
    | SECURITY: keep this list to the hosts you publish documents from. It is
    | the server-side request forgery guard.
    |
    */

    'fetch' => [
        'allowed_hosts' => [],
        'max_bytes' => 100 * 1024 * 1024,
        'timeout' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Index
    |--------------------------------------------------------------------------
    |
    | Chunks are indexed in Elasticsearch (9.1 or later) through Stretch, in
    | dated generations (`{alias}-{YmdHi}`) behind one alias.
    |
    | connection:       The Stretch connection for searches (ALMANAC_CONNECTION).
    | write_connection: The Stretch connection for writes, aliases and
    |                   inference warm-up; null uses `connection`.
    | alias:            The alias readers search (ALMANAC_ALIAS). Never the
    |                   name of an existing concrete index.
    | inference:        The semantic field's endpoint, which you create with
    |                   the Elasticsearch inference API (ELSER, E5, OpenAI,
    |                   Cohere, Bedrock, …): `id` (ALMANAC_INFERENCE_ID;
    |                   required to write, because an unnamed semantic_text
    |                   field resolves to a cluster default that changes
    |                   between versions), `search_id` (optional) and
    |                   `max_input_tokens`. Changing it needs a new generation.
    |
    */

    'index' => [
        'connection' => env('ALMANAC_CONNECTION', 'default'),
        'write_connection' => env('ALMANAC_WRITE_CONNECTION'),
        'alias' => env('ALMANAC_ALIAS', 'almanac'),
        'inference' => [
            'semantic' => [
                'id' => env('ALMANAC_INFERENCE_ID'),
                'search_id' => env('ALMANAC_SEARCH_INFERENCE_ID'),
                'max_input_tokens' => 512,
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Inference warm-up
    |--------------------------------------------------------------------------
    |
    | Before a run writes, it asks every inference endpoint for one embedding,
    | because an adaptive-allocation endpoint can take minutes to scale up from
    | zero. A run fails before any write when an endpoint does not answer.
    |
    | enabled:         Warm before writing.
    | request_timeout: The server-side inference timeout (an Elasticsearch
    |                  time value), below the connection's HTTP timeout.
    | wait_seconds:    Seconds between attempts.
    | attempts:        Attempts before the run fails.
    |
    */

    'warm' => [
        'enabled' => filter_var(env('ALMANAC_WARM_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'request_timeout' => '20s',
        'wait_seconds' => 30,
        'attempts' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Overlapping runs and the import window
    |--------------------------------------------------------------------------
    |
    | A scheduled run skips while an older run of its own flow is running,
    | waiting, or pending for less than `pending_minutes`. An `initial` run
    | waits `wait_minutes`, up to `max_waits` times, then runs with a warning.
    |
    | A run reads documents changed since the start of its flow's last
    | completed run, minus `window.overlap_minutes`.
    |
    */

    'overlap' => [
        'pending_minutes' => 60,
        'wait_minutes' => 5,
        'max_waits' => 6,
    ],

    'window' => [
        'overlap_minutes' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Search
    |--------------------------------------------------------------------------
    |
    | default_collection: Used when a request names none.
    | guests:             Let unauthenticated callers search, retrieve and
    |                     read `public` documents (ALMANAC_GUESTS). Off by
    |                     default. SECURITY: on, everything public in the
    |                     index is world-readable, to anonymous agents too.
    | mode:               hybrid (BM25 and semantic fused by RRF, the
    |                     default), lexical, semantic or linear.
    | rank_window:        Candidates each first-stage retriever contributes.
    | rrf:                rank_constant (60) and optional per-retriever
    |                     weights (Elasticsearch 9.2+), e.g.
    |                     ['lexical' => 1.0, 'semantic' => 1.0].
    | linear:             weights and normalizer (minmax) for `linear` mode.
    | rerank:             A cross-encoder second stage (text_similarity_reranker),
    |                     off by default: it adds a model call per query.
    |                     inference_id is required when enabled. A request can
    |                     turn it off, never on.
    | boost_weight:       The weight of each boost-owner clause (0 sends none).
    | max_size:           The largest page of documents.
    | chunks_per_result:  Best chunks returned per document.
    | max_passage_chars:  Passage text is cut at a word boundary beyond this.
    | include_boxes:      Return block boxes on HTTP (MCP omits them).
    | facets:             sample_size (semantic hits sampled for facet counts),
    |                     size (values per facet), all_size (values in the
    |                     no-query listing).
    | preprocessors:      Ordered Search\Contracts\QueryPreprocessor classes.
    | events:             include_query: put the query text in the search
    |                     events (on by default). PRIVACY: queries can hold
    |                     personal data, and go wherever you send the events
    |                     (Spotlight, if you map them). Query text is never
    |                     written to application logs.
    |
    */

    'search' => [
        'default_collection' => env('ALMANAC_DEFAULT_COLLECTION'),
        'guests' => filter_var(env('ALMANAC_GUESTS', false), FILTER_VALIDATE_BOOLEAN),
        'mode' => env('ALMANAC_MODE', 'hybrid'),
        'rank_window' => 50,
        'rrf' => [
            'rank_constant' => 60,
            'weights' => null,
        ],
        'linear' => [
            'weights' => ['lexical' => 1.0, 'semantic' => 1.0],
            'normalizer' => 'minmax',
        ],
        'rerank' => [
            'enabled' => filter_var(env('ALMANAC_RERANK_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
            'inference_id' => env('ALMANAC_RERANK_INFERENCE_ID'),
            'window' => 50,
            'allow_failures' => true,
        ],
        'boost_weight' => 1.0,
        'max_size' => 20,
        'chunks_per_result' => 3,
        'max_passage_chars' => 2000,
        'include_boxes' => true,
        'facets' => [
            'sample_size' => 100,
            'size' => 20,
            'all_size' => 1000,
        ],
        'preprocessors' => [
            TrimAndNormalize::class,
            ExtractQuotedPhrases::class,
        ],
        'events' => [
            'include_query' => filter_var(env('ALMANAC_EVENTS_INCLUDE_QUERY', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Retrieval for RAG
    |--------------------------------------------------------------------------
    |
    | Passage retrieval for agents: top-k passages under a token budget, at
    | most `max_per_document` from one document.
    |
    */

    'retrieve' => [
        'default_k' => 8,
        'max_k' => 30,
        'default_token_budget' => 3000,
        'max_token_budget' => 12000,
        'max_per_document' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Access
    |--------------------------------------------------------------------------
    |
    | Who reads what, applied as a pre-filter on every retrieval path
    | (search, retrieve, read, facets, listings, collection tools, eval runs).
    |
    | scope:              A Search\Contracts\AccessScope class; null uses the
    |                     ability-based scope: guests read `public` (when
    |                     search.guests is on), searchers read `public`,
    |                     holders of almanac.documents.view-internal read
    |                     `internal` too, and `restricted` documents are read
    |                     by holders of one of their principal tokens.
    | principal_resolver: A Search\Contracts\PrincipalResolver class; null
    |                     gives `user:{morph}:{key}` plus `role:{name}` for
    |                     the actor's roles.
    |
    */

    'access' => [
        'scope' => null,
        'principal_resolver' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | The almanac:prune flow deletes trashed documents (with their versions and
    | chunks) after `trashed_days`, and superseded versions after
    | `superseded_days`. almanac:purge erases a document at once.
    |
    */

    'retention' => [
        'trashed_days' => 30,
        'superseded_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Index lifecycle
    |--------------------------------------------------------------------------
    |
    | require_eval:          Refuse to point the alias at a generation unless
    |                        it has an eval run on every set of its
    |                        collections at least as good as the live one's.
    | tolerance:             How far the primary metric may fall.
    | max_regressed_queries: The most queries whose metric may fall (null:
    |                        unlimited).
    |
    */

    'lifecycle' => [
        'require_eval' => filter_var(env('ALMANAC_REQUIRE_EVAL', true), FILTER_VALIDATE_BOOLEAN),
        'tolerance' => 0.0,
        'max_regressed_queries' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Evaluation
    |--------------------------------------------------------------------------
    |
    | relevant_grade:          The lowest grade (0-3) counted as relevant for
    |                          recall, MRR and hit.
    | pool_depth:              Results per run pooled for judging.
    | gate_on_model_judgments: Let `source: model` judgments count for the
    |                          alias gate.
    |
    */

    'eval' => [
        'relevant_grade' => 1,
        'pool_depth' => 10,
        'gate_on_model_judgments' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Schedule
    |--------------------------------------------------------------------------
    |
    | enabled: Merge `crons` into impex.schedule (ALMANAC_SCHEDULED). Off by
    |          default, so the package lands dormant.
    | crons:   Flow slug => cron.
    |
    */

    'schedule' => [
        'enabled' => filter_var(env('ALMANAC_SCHEDULED', false), FILTER_VALIDATE_BOOLEAN),
        'crons' => [
            'almanac:sync' => '0 * * * *',
            'almanac:ingest' => '15 * * * *',
            'almanac:index-directories' => '30 * * * *',
            'almanac:sweep' => '0 3 * * 0',
            'almanac:prune' => '0 4 * * *',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Database
    |--------------------------------------------------------------------------
    |
    | connection: Keep Almanac's tables on their own connection
    |             (ALMANAC_DB_CONNECTION); null uses the app's default.
    |
    */

    'database' => [
        'connection' => env('ALMANAC_DB_CONNECTION'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tables
    |--------------------------------------------------------------------------
    |
    | The table each record lives in. Change a name before the migrations run.
    |
    */

    'tables' => [
        'documents' => 'almanac_documents',
        'document_owners' => 'almanac_document_owners',
        'document_terms' => 'almanac_document_terms',
        'document_versions' => 'almanac_document_versions',
        'document_chunks' => 'almanac_document_chunks',
        'index_generations' => 'almanac_index_generations',
        'eval_sets' => 'almanac_eval_sets',
        'eval_queries' => 'almanac_eval_queries',
        'eval_judgments' => 'almanac_eval_judgments',
        'eval_runs' => 'almanac_eval_runs',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | enabled:    Serve the JSON API (ALMANAC_ROUTES_ENABLED).
    | prefix:     Where it is served.
    | middleware: Runs behind Passport's `auth:api` by default. Always keep an
    |             authentication middleware here: search.guests is how
    |             unauthenticated callers are let in, not this list.
    |
    */

    'routes' => [
        'enabled' => filter_var(env('ALMANAC_ROUTES_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'prefix' => 'api/almanac',
        'middleware' => ['api', 'auth:api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP
    |--------------------------------------------------------------------------
    |
    | Almanac's MCP server: passage retrieval, document search and reading for
    | agents, plus document management.
    |
    | web:              Serve it over HTTP at `route`, behind `middleware`
    |                   (ALMANAC_MCP_WEB_ENABLED); always keep an
    |                   authentication middleware here.
    | local:            Serve it over stdio as `php artisan mcp:start almanac`.
    |                   On only while APP_ENV is `local`.
    | max_output_bytes: Tool results stay under this; passages are dropped
    |                   from the end beyond it, and the summary says so.
    |
    | Guests: this route always authenticates. With search.guests on, a host
    | that wants guests on MCP registers AlmanacServer on its own route
    | without the authentication middleware: guests then search, retrieve
    | and read public documents, and every other tool refuses them.
    |
    */

    'mcp' => [
        'web' => [
            'enabled' => filter_var(env('ALMANAC_MCP_WEB_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'route' => 'mcp/almanac',
            'middleware' => ['api', 'auth:api'],
        ],
        'local' => [
            'enabled' => filter_var(env('ALMANAC_MCP_LOCAL_ENABLED', env('APP_ENV') === 'local'), FILTER_VALIDATE_BOOLEAN),
            'handle' => 'almanac',
        ],
        'max_output_bytes' => 48 * 1024,
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | enabled: On (the default, ALMANAC_AUTHORIZATION_ENABLED), the API and
    |          the tools check the abilities below. Off, every signed-in
    |          caller may manage documents and read `internal` ones. This is a
    |          security setting: leave it on in production.
    |
    | The bundled policies ask the abilities in `abilities` of the role store
    | (Guardian), or of the Gate without one. `policies` is the policy the
    | Gate uses for each Almanac model.
    |
    */

    'authorization' => [
        'enabled' => filter_var(env('ALMANAC_AUTHORIZATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'abilities' => [
        'search' => 'almanac.documents.search',
        'view_internal' => 'almanac.documents.view-internal',
        'manage' => 'almanac.documents.manage',
        'purge' => 'almanac.documents.purge',
        'manage_indexes' => 'almanac.indexes.manage',
        'run_evals' => 'almanac.evals.run',
        'judge' => 'almanac.evals.judge',
        'view_audit' => 'almanac.audit.view',
    ],

    'policies' => [
        DocumentModel::class => DocumentPolicy::class,
        DocumentOwnerModel::class => DocumentOwnerPolicy::class,
        DocumentTermModel::class => DocumentTermPolicy::class,
        DocumentVersionModel::class => DocumentVersionPolicy::class,
        DocumentChunkModel::class => DocumentChunkPolicy::class,
        IndexGenerationModel::class => IndexGenerationPolicy::class,
        EvalSetModel::class => EvalSetPolicy::class,
        EvalQueryModel::class => EvalQueryPolicy::class,
        EvalJudgmentModel::class => EvalJudgmentPolicy::class,
        EvalRunModel::class => EvalRunPolicy::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit
    |--------------------------------------------------------------------------
    |
    | refactor-circus/keen records every write (documents registered, updated,
    | withdrawn, deleted and purged, ingests asked for, generations created,
    | pointed and retired, eval runs and judgments). Almanac serves the
    | history itself, behind `keen.history` below. Searches, retrievals and
    | reads are not audited: they fire events for analytics instead. A purge
    | is recorded with ids only, never content.
    |
    | enabled: On by default (ALMANAC_AUDIT_ENABLED). Off, Keen records nothing.
    |
    | With Laravel Pennant, `audit.enabled` is only the starting value of the
    | `almanac.keen` flag, which then decides, for everyone.
    |
    */

    'audit' => [
        'enabled' => filter_var(env('ALMANAC_AUDIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Spotlight
    |--------------------------------------------------------------------------
    |
    | refactor-circus/spotlight, the suite's analytics, tracks these events
    | for signed-in users when it is installed. Without it, nothing reads
    | this section.
    |
    | enabled: On by default (ALMANAC_SPOTLIGHT_ENABLED). With Laravel Pennant
    |          this is only the starting value of `almanac.spotlight`.
    | events:  The events to track, by class, and the name of each in your
    |          analytics. Each stores the keys of its models and its enums,
    |          numbers and booleans, never text. Remove a line to stop
    |          tracking it, or add any other event of Almanac's, such as a
    |          failed one (`...FailedActionEvent`). `spotlight.events` in
    |          Spotlight's own config wins over this list.
    |
    */

    'spotlight' => [
        'enabled' => filter_var(env('ALMANAC_SPOTLIGHT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'events' => [
            DocumentRegisteredActionEvent::class => 'Document Registered',
            DocumentUpdatedActionEvent::class => 'Document Updated',
            DocumentWithdrawnActionEvent::class => 'Document Withdrawn',
            DocumentDeletedActionEvent::class => 'Almanac Document Deleted',
            DocumentPurgedActionEvent::class => 'Document Purged',
            DocumentPagesImportedActionEvent::class => 'Document Pages Imported',
            DocumentReadActionEvent::class => 'Document Read',
            DocumentsSearchedActionEvent::class => 'Documents Searched',
            PassagesRetrievedActionEvent::class => 'Passages Retrieved',
            GenerationCreatedActionEvent::class => 'Index Generation Created',
            GenerationRetiredActionEvent::class => 'Index Generation Retired',
            AliasPointedActionEvent::class => 'Index Alias Pointed',
            EvalSetImportedActionEvent::class => 'Eval Set Imported',
            EvalRanActionEvent::class => 'Eval Ran',
            JudgmentsRecordedActionEvent::class => 'Judgments Recorded',
            MarkdownExportedActionEvent::class => 'Markdown Exported',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Keen history
    |--------------------------------------------------------------------------
    |
    | Where Almanac serves its audit history, read by Keen. Each flag is read
    | strictly: only the boolean true serves. The host's keen.history.enabled
    | switches every package's history off.
    |
    | history.routes: true by default (ALMANAC_KEEN_HISTORY_ROUTES).
    |                 GET {prefix}/history (almanac.history.index), behind
    |                 routes.middleware, so keep auth:api there.
    | history.mcp:    true by default (ALMANAC_KEEN_HISTORY_MCP). The
    |                 list-almanac-history-tool on Almanac's MCP server,
    |                 while audit.enabled is on.
    |
    | Security: one record's history needs view on it, the whole history the
    | almanac.audit.view ability; guests are always refused.
    |
    */

    'keen' => [
        'history' => [
            'routes' => filter_var(env('ALMANAC_KEEN_HISTORY_ROUTES', true), FILTER_VALIDATE_BOOLEAN),
            'mcp' => filter_var(env('ALMANAC_KEEN_HISTORY_MCP', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cortex
    |--------------------------------------------------------------------------
    |
    | Cortex finds Almanac's MCP server through Keystone's package registry and
    | offers its tools to agents as `almanac__{tool}`; Almanac calls nothing
    | of Cortex's, and Cortex reads this section.
    |
    | enabled: On by default (ALMANAC_CORTEX_ENABLED).
    | server:  The server's name in Cortex.
    | tools:   Limits which tools are offered (null offers all).
    |
    */

    'cortex' => [
        'enabled' => filter_var(env('ALMANAC_CORTEX_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'server' => 'almanac',
        'tools' => null,
    ],

];
