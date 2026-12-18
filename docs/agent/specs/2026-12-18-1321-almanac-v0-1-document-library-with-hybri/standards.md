# Standards for Almanac v0.1

| Standard | File | Source | Why it applies |
| --- | --- | --- | --- |
| architecture/domain-modules | vendor/refactor-circus/standards/standards/architecture/domain-modules.md | refactor-circus/standards@dev-main | Six domains under src/Domains (Library, Document, Ingest, Index, Search, Eval), each with its provider and routes.php (AC 1) |
| architecture/naming | vendor/refactor-circus/standards/standards/architecture/naming.md | refactor-circus/standards@dev-main | {Entity}Model, {Verb}{Entity}Action, {Action}Data, ActionEvent and lifecycle event names; flows {Verb}{Entity}Flow |
| architecture/configuration | vendor/refactor-circus/standards/standards/architecture/configuration.md | refactor-circus/standards@dev-main | One config/almanac.php with banners, safe defaults, tables and connection (AC 77-80) |
| architecture/container-bindings | vendor/refactor-circus/standards/standards/architecture/container-bindings.md | refactor-circus/standards@dev-main | SearchClient, InferenceWarmer, PublicationRule, OwnerResolver, Chunker, TokenEstimator, Redactor, AccessScope, PrincipalResolver, QueryPreprocessor contracts |
| architecture/dependencies | vendor/refactor-circus/standards/standards/architecture/dependencies.md | refactor-circus/standards@dev-main | Require Keystone, Keen, Impex, Tarmac, Stretch, laravel/mcp; no class_exists guards; strict flags (AC 3) |
| architecture/public-api | vendor/refactor-circus/standards/standards/architecture/public-api.md | refactor-circus/standards@dev-main | Thin Almanac entry point and facade (AC 4) |
| architecture/service-providers | vendor/refactor-circus/standards/standards/architecture/service-providers.md | refactor-circus/standards@dev-main | Publish tags, strict flags, schedule merge, listeners |
| data/data-objects | vendor/refactor-circus/standards/standards/data/data-objects.md | refactor-circus/standards@dev-main | RegisterDocumentData (Missing for owners/terms), SearchDocumentsData, RetrievePassagesData and every action input |
| data/value-objects | vendor/refactor-circus/standards/standards/data/value-objects.md | refactor-circus/standards@dev-main | Passage, Citation, AccessFilter, Pipeline, ChunkData and enums |
| errors/exceptions | vendor/refactor-circus/standards/standards/errors/exceptions.md | refactor-circus/standards@dev-main | AlmanacException base and runtime subclasses |
| actions/actions-events | vendor/refactor-circus/standards/standards/actions/actions-events.md | refactor-circus/standards@dev-main | Every write is an action with an event pair recorded by Keen; reads fire their own events (AC 58, 81) |
| actions/domain-guards | vendor/refactor-circus/standards/standards/actions/domain-guards.md | refactor-circus/standards@dev-main | Gate, alias, retire and unknown-type refusals as ValidationException |
| models/models | vendor/refactor-circus/standards/standards/models/models.md | refactor-circus/standards@dev-main | Configurable tables, connection, a policy per model |
| models/migrations | vendor/refactor-circus/standards/standards/models/migrations.md | refactor-circus/standards@dev-main | Three fixed-date migrations, published not loaded (AC 6) |
| models/lifecycle-events | vendor/refactor-circus/standards/standards/models/lifecycle-events.md | refactor-circus/standards@dev-main | An event per hook, soft-delete set on DocumentModel (AC 14) |
| models/stored-identifiers | vendor/refactor-circus/standards/standards/models/stored-identifiers.md | refactor-circus/standards@dev-main | Slugs, chunk keys, generation names, collection keys (AC 7, 11) |
| http/routes | vendor/refactor-circus/standards/standards/http/routes.md | refactor-circus/standards@dev-main | One package route group from config (AC 60) |
| http/request-persist | vendor/refactor-circus/standards/standards/http/request-persist.md | refactor-circus/standards@dev-main | HTTP and MCP requests persist to the same action (AC 60-61) |
| http/resources | vendor/refactor-circus/standards/standards/http/resources.md | refactor-circus/standards@dev-main | JSON resources per model plus passage and result resources |
| http/authorization | vendor/refactor-circus/standards/standards/http/authorization.md | refactor-circus/standards@dev-main | Abilities, policies, access scope on every retrieval path, Keen history rule (AC 55, 81-82) |
| testing/test-layers | vendor/refactor-circus/standards/standards/testing/test-layers.md | refactor-circus/standards@dev-main | Behaviour at the action layer; HTTP and MCP test wiring (AC 97) |
| testing/arch-tests | vendor/refactor-circus/standards/standards/testing/arch-tests.md | refactor-circus/standards@dev-main | Seams, ScopedQuery as the only filter builder, no class_exists, no env() (AC 99) |
