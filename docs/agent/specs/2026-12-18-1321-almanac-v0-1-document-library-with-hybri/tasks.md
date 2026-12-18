# Tasks: Almanac v0.1

## Group 1: Package foundation
depends on: none
files: config/almanac.php, src/Almanac.php, src/AlmanacServiceProvider.php, src/Facades/Almanac.php, src/Domains/DomainServiceProvider.php, src/Support/**, src/Exceptions/**, src/Http/Requests/Request.php, src/Mcp/**, testbench.yaml, tests/TestCase.php, tests/Pest.php, tests/ArchTest.php, tests/Feature/PackageTest.php, tests/Feature/ConfigTest.php, tests/Fixtures/**
criteria: 1, 3, 4, 77, 78, 80, 82, 99

- [x] 1.1 Write PackageTest, ConfigTest, PermissionsTest and the ArchTest rules
- [x] 1.2 Config with every section and banner, Tables, AlmanacAbilities, exception base, provider on Keystone's PackageServiceProvider, DomainServiceProvider, entry point and facade skeleton, TestCase
- [x] 1.3 Run composer test:unit; all green

## Group 2: Library and Document domain
depends on: 1
files: database/migrations/2026_01_01_000001_*, database/factories/**, src/Domains/Library/**, src/Domains/Document/**, tests/Feature/Document/**, tests/Feature/Library/**
criteria: 6, 7, 8, 9, 10, 11, 14, 15, 16, 17, 18, 83

- [x] 2.1 Write action, model, scope, factory, resolver and publication tests
- [x] 2.2 Migration, models, enums, lifecycle events, policies, resources, factories; Register/Update/Withdraw/Delete actions; owner resolvers; collections and PublicationRule (ImportDocumentPagesAction moved to Group 4: it needs the Markdown chunker)
- [x] 2.3 Run composer test:unit; all green

## Group 3: Index domain
depends on: 2
files: database/migrations/2026_01_01_000002_*, src/Domains/Index/**, src/Testing/FakeSearchClient.php, tests/Feature/Index/**, tests/Unit/Index/**
criteria: 2, 5, 12, 31, 36, 37, 38, 39, 40, 42, 43, 44, 92

- [x] 3.1 Write mapping, pipeline hash, writer, generation lifecycle, compare, warm and doctor tests
- [x] 3.2 SearchClient contract, Stretch adapter and fake, alias reads on the SearchClient (aliasTargets; no separate AliasReader), InferenceWarmer (StretchInferenceWarmer), IndexMapping, Pipeline, ChunkWriter, Create/Point/Retire/Compare actions, console commands
- [x] 3.3 Run composer test:unit; all green

## Group 4: Ingest domain
depends on: 3
files: src/Domains/Ingest/**, tests/Feature/Ingest/**, tests/Unit/Ingest/**
criteria: 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30, 32, 33, 34, 35, 41, 79

- [x] 4.1 Write chunker, fetcher, window, stand-aside, reconcile, flow, incremental-write, prune and purge tests
- [x] 4.2 Chunkers, token estimator, redactor, SafeFetcher, WriteDocumentChunksAction, ReconcileDocumentAction, PurgeDocumentAction, flows, listeners (SignalIndexRunOnParseSettled, FailVersionOnRunFailed), schedule merge, backfill, ImportDocumentPagesAction (moved from Group 2)
- [x] 4.3 Run composer test:unit; all green

## Group 5: Search domain
depends on: 3
files: src/Domains/Search/Actions/**, src/Domains/Search/Data/**, src/Domains/Search/Contracts/**, src/Domains/Search/Support/**, src/Domains/Search/Services/**, src/Domains/Search/Events/**, src/Domains/Search/Preprocessors/**, tests/Feature/Search/**, tests/Unit/Search/**
criteria: 45, 46, 47, 48, 49, 50, 51, 52, 53, 54, 55, 56, 57, 58, 59, 93

- [x] 5.1 Write request-body, access, facets, retrieve, read and preprocessor tests
- [x] 5.2 ScopedQuery, AccessScope, PrincipalResolver, RetrieverBody, Facets, Citations, Budget, preprocessors, Search/Retrieve/Read actions and events
- [x] 5.3 Run composer test:unit; all green

## Group 6: Eval domain
depends on: 5
files: database/migrations/2026_01_01_000003_*, src/Domains/Eval/**, tests/Feature/Eval/**, tests/Unit/Eval/**
criteria: 13, 69, 70, 71, 72, 73, 74, 75

- [x] 6.1 Write metric golden, TREC round-trip, randomisation, run and gate tests
- [x] 6.2 Models, Metrics, PairedRandomisation (the paired test), TrecFormat, import/run/judge/import-run/export-run actions and commands; wire runs into the alias gate
- [x] 6.3 Run composer test:unit; all green

## Group 7: HTTP API and MCP
depends on: 4, 5, 6
files: src/Domains/*/Http/**, src/Domains/*/Mcp/**, src/Domains/*/routes.php, src/Mcp/**, tests/Feature/Http/**, tests/Feature/Mcp/**, workbench/**, openapi.json
criteria: 60, 61, 62, 63, 64, 65

- [x] 7.1 Write HTTP route and MCP tool tests
- [x] 7.2 Routes, controllers, requests, resources, MCP server, tools, resource templates, collection tools, byte budget, OpenAPI export
- [x] 7.3 Run composer test:unit; all green

## Group 8: Directory collections, integrations and docs
depends on: 7
files: src/Domains/Library/Actions/IndexDirectoryAction.php, src/Domains/Library/Actions/ExportMarkdownAction.php, src/Domains/Library/Flows/**, tests/Feature/Library/Directory*, tests/Feature/Integration/**, README.md, CHANGELOG.md, resources/boost/**
criteria: 66, 67, 68, 76, 81, 84, 85, 86, 87, 88, 94, 95, 96, 97, 98

- [x] 8.1 Write directory, export, Dromedary source and Keen history tests (Cortex discovery is the package registry's `server()` entry, covered by PackageTest/ConfigTest)
- [x] 8.2 Directory collections, Markdown export, Dromedary source, Keen history rule, opt-in cluster suite, README, Boost skill, CHANGELOG (no Atrium module and no TypeScript client: cut, B-16)
- [x] 8.3 Run composer test:unit; all green
