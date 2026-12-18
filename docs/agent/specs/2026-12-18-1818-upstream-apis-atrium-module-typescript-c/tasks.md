# Tasks: Upstream APIs, Atrium module, TypeScript client, Keen 4

## Group 1: Purge and heading levels (Tarmac)
depends on: none
files: src/Domains/Ingest/Actions/PurgeDocumentAction.php, src/Domains/Ingest/Support/SourceBlock.php, src/Domains/Ingest/Services/VersionChunker.php, src/Domains/Ingest/Services/StructuredChunker.php, tests/Unit/Ingest/StructuredChunkerTest.php, tests/ArchTest.php
criteria: 1, 2

- [x] 1.1 Write tests: chunker takes Tarmac's level over marks; ArchTest without the DeleteDocumentAction allow-list entry
- [x] 1.2 Purge through `Tarmac::delete()`; carry `level` from BlockModel through SourceBlock into StructuredChunker
- [x] 1.3 Run composer test:unit; all green

## Group 2: Retrievers and client calls (Stretch)
depends on: none
files: src/Domains/Search/Support/RetrieverBody.php, src/Domains/Index/Services/StretchSearchClient.php, tests/Feature/Search/SearchDocumentsTest.php, tests/Feature/Index/StretchSearchClientTest.php, tests/ArchTest.php
criteria: 3, 4, 5, 6

- [x] 2.1 Update the golden rrf/linear bodies; add the unknown-normalizer test and the adapter test over a mocked Stretch client; ArchTest rules for RetrieverBody
- [x] 2.2 Compose RetrieverBody with RetrieverBuilder; aliasTargets()/inference() through the Stretch client
- [x] 2.3 Run composer test:unit; all green

## Group 3: Parked flows under runSync (Impex)
depends on: none
files: tests/Feature/Ingest/IndexDocumentFlowTest.php, tests/Feature/Ingest/IngestDocumentsFlowTest.php, tests/Feature/Ingest/PurgeDocumentActionTest.php, tests/Feature/Ingest/BackfillGenerationFlowTest.php
criteria: 7

- [x] 3.1 Run the index and ingest flows with `Flows::run` (runSync); assert the parked run waits with nothing written and resumes once
- [x] 3.2 Remove the queue-started workaround and its comment
- [x] 3.3 Run composer test:unit; all green

## Group 4: Keen 4, stray HTTP, constraints
depends on: none
files: config/almanac.php, src/AlmanacServiceProvider.php, src/Mcp/AlmanacServer.php, tests/TestCase.php, tests/Pest.php, tests/Feature/Integration/HistoryTest.php, tests/Feature/Mcp/ServerTest.php, tests/Feature/PackageTest.php, composer.json, docs/agent/standards-feedback.md
criteria: 8, 9, 10, 11, 12

- [x] 4.1 Write tests: history route on/off by flag, history tool once and only while the flag is on and Almanac audits, no stray HTTP before and after a reboot
- [x] 4.2 `keen.history` config; `Keen::historyRoutes('almanac')` in the API group; `Keen::historyTools('almanac')` in `createContext()`; `Http::preventStrayRequests()` in the test base and `rebootWith()`; bump the constraints
- [x] 4.3 Run composer test:unit; all green

## Group 5: TypeScript client
depends on: 4
files: client/**, bin/client-stamp.php, composer.json (scripts), tests/Feature/OpenApiTest.php, .gitignore
criteria: 13, 14

- [ ] 5.1 Write the OpenApiTest stamp check (fails on a stale client)
- [ ] 5.2 Add `client/` (package, tsconfig, index.ts, generated schema, dist), `bin/client-stamp.php`, `composer client:generate`
- [ ] 5.3 Run composer test:unit and `npm --prefix client run typecheck`; all green

## Group 6: Atrium module and CI
depends on: 5
files: atrium/**, dist/atrium/**, composer.json (extra.atrium), tests/Feature/AtriumModuleTest.php, .github/workflows/tests.yml, README.md, CHANGELOG.md
criteria: 15, 16, 17, 18, 19, 20

- [ ] 6.1 Write the Vitest tests (integration manifest, pages, widgets, search source, accessibility) and the PHP build-staleness test
- [ ] 6.2 Build the module: routes, screens, pages, widgets, search source, locale, integration.json; build into dist/atrium; declare extra.atrium
- [ ] 6.3 CI client and atrium jobs; README and CHANGELOG
- [ ] 6.4 Run `pnpm typecheck && pnpm test && pnpm build` in atrium/ and composer test:unit; all green
