# References

| Reference | Location | Relevance | Pattern to borrow |
| --- | --- | --- | --- |
| Callsheet Keen 4 adoption | ../Callsheet--2026-12-18-1803-keen-4-scoped-redaction-json-objects, commit 139832c | Same Keen 4 change in a sibling | `keen.history` config banner, `loadApiRoutesFrom(fn () => Keen::historyRoutes(key))`, `createContext()` spreading `Keen::historyTools(key)`, `rebootWith()` + `Http::preventStrayRequests()` in the test base |
| Callsheet Atrium module and client | same worktree: `atrium/`, `client/`, `bin/client-stamp.php`, `dist/atrium`, `extra.atrium`, `.github/workflows/tests.yml` | Template for the module, the client and CI | `atriumModule()` Vite config, `defineAtriumModule()`, `integration.json` screens/widgets/search sources, `mockPackageApi` tests, axe accessibility test, `openapi.sha256` stamp checked by OpenApiTest |
| Tarmac delete API | ../Tarmac--2026-12-18-1803-delete-api-and-keen-4: `src/Tarmac.php` `delete()`, `BlockModel::$level` | Purge and chunker | `Tarmac::delete(uuid)` returns false for an unknown uuid |
| Stretch retrievers | ../Stretch--2026-12-18-1750-retrievers-and-inference-for-hybrid-sear: `RetrieverBuilder`, `Normalizer`, `ClientContract::aliasTargets()/inference()` | RetrieverBody and StretchSearchClient | `rrf([...weighted()], rankWindowSize, rankConstant, filter)`, `linear(...)`, `textSimilarityReranker(...)`; `filter: []` sends no key |
| Impex parked-flow fix | ../Impex--2026-12-18-1803-parked-flows-in-sync-runs-keen-4 CHANGELOG "Fixed" | Flow tests | `Flows::run()` (runSync) returns a parked run `waiting`; `Flows::travelTo()` resumes it |
