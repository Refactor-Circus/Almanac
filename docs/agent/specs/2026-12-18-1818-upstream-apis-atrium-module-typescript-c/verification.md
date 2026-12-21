# Verification: Upstream APIs, Atrium module, TypeScript client, Keen 4

Date: 2026-12-18 · Result: PASS

Run against the unmerged upstream branches linked through the gitignored `composer.local.json` (shape.md S-07).

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: purge through `Tarmac::delete()` | pass | tests/Feature/Ingest/PurgeDocumentActionTest.php "purges the Tarmac documents too when asked"; tests/ArchTest.php "Tarmac is reached only through its facade, ..." (no allow-list entry) |
| Criterion 2: Tarmac heading level | pass | tests/Unit/Ingest/StructuredChunkerTest.php "takes the heading level Tarmac reports over Markdown marks", "reads heading levels from Markdown marks, counting doubled marks once" |
| Criterion 3: Stretch retriever bodies | pass | tests/Feature/Search/SearchDocumentsTest.php "sends a hybrid rrf retriever with every filter, ...", "sends weighted rrf and linear retrievers from config", "reranks only when config turns it on, ..." |
| Criterion 4: unknown normalizer | pass | tests/Feature/Search/SearchDocumentsTest.php "refuses a linear normalizer Elasticsearch does not know" |
| Criterion 5: aliasTargets/inference via Stretch client | pass | tests/Feature/Index/StretchSearchClientTest.php (both tests); tests/Feature/Ingest/WarmInferenceTest.php |
| Criterion 6: Stretch use confined | pass | tests/ArchTest.php "Elasticsearch is reached only through the SearchClient adapter", "the retriever body only builds with Stretch, never sends" |
| Criterion 7: parked flows under runSync | pass | tests/Feature/Ingest/IndexDocumentFlowTest.php "parks on the parsed signal under runSync while Tarmac works in the background, then resumes once", "fails the version when the parse does not settle within the parse wait"; IngestDocumentsFlowTest "waits for an older run when initial, ..." now via Flows::run |
| Criterion 8: keen.history flags | pass | config/almanac.php `keen.history`; tests/Feature/PackageTest.php "follows the suite config pattern" |
| Criterion 9: history route by flag | pass | tests/Feature/Integration/HistoryTest.php (all six tests) |
| Criterion 10: history tool once by flag | pass | tests/Feature/Mcp/ServerTest.php "offers the history tool once, only while its flag is on and Almanac audits" |
| Criterion 11: no stray HTTP | pass | tests/Feature/PackageTest.php "lets no test make a real HTTP call, before or after a reboot"; tests/TestCase.php, tests/Pest.php `rebootWith()` |
| Criterion 12: constraints | pass | composer.json require (keen ^4.0, keystone ^4.0, tarmac ^0.3, stretch ^1.2, impex ^3.1) |
| Criterion 13: TypeScript client | pass | client/; `composer client:generate`; `npm --prefix client run typecheck` green |
| Criterion 14: staleness | pass | tests/Feature/OpenApiTest.php "commits the document a fresh export gives", "documents every route, ...", "stamps the client with the committed openapi.json", "commits the generated schema and the built client", "generates the schema from every documented path" |
| Criterion 15: build and extra.atrium | pass | tests/Feature/AtriumModuleTest.php (five tests, including "was built from the module's sources as they are now") |
| Criterion 16: screens | pass | atrium/test/integration.test.ts, library.test.ts, document.test.ts, playground.test.ts, evals.test.ts, generations.test.ts |
| Criterion 17: widgets, search source, i18n | pass | atrium/test/widgets.test.ts, search.test.ts, integration.test.ts |
| Criterion 18: WCAG 2.2 AA | pass | atrium/test/accessibility.test.ts (24 tests) |
| Criterion 19: JS gates | pass | `pnpm typecheck`, `pnpm test` (83 tests), `pnpm build` in atrium/ |
| Criterion 20: CI jobs | pass | .github/workflows/tests.yml `client` and `ui` jobs |
| Tasks | pass | every box ticked |
| Full gate | pass | `composer test` exit 0 (PHPStan 0 errors, Pint, type coverage 100%, Pest 335 passed, 1 skipped: the opt-in cluster group) |
| Standards drift | pass | `vendor/bin/ringside check` passed |

- **Suite integration (2026-12-18).** Impex tagged its Keen 4 adoption as 4.0, so S-01 resolves to `impex ^4.0`. The Atrium module takes the SDK from the unpushed Atrium final worktree (`file:../../Atrium--2026-12-18-1804-integration-fixtures-for-new-screens-kee/ui/sdk`); switch it to `github:refactor-circus/atrium#<released sha>&path:ui/sdk` and re-run `pnpm install` before pushing.
