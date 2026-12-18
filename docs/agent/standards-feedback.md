# Standards Feedback

Every time work has to break a standard, add a row. `/ring-master-discover-standards` reads this log, so changes to the shared standards are based on evidence.

| Date | Spec | Standard | Deviation | Why |
| --- | --- | --- | --- | --- |
| 2026-12-18 | 2026-12-18-1321-almanac-v0-1-document-library-with-hybri | testing/arch-tests (actions write inside a transaction) | ExportMarkdownAction is exempted from the transaction rule in tests/ArchTest.php | It writes and deletes files on a disk, never rows, so a database transaction would guard nothing. The Keystone helper matches `->delete(` on a Filesystem too. |
| 2026-12-18 | 2026-12-18-1321-almanac-v0-1-document-library-with-hybri | architecture/dependencies (reach a sibling only through its facade) | PurgeDocumentAction calls Tarmac's internal DeleteDocumentAction (allow-listed in the ArchTest). Almanac::fakeParser() imports Tarmac's ParsedDocument and FakeParser types | Tarmac's facade has no delete() yet (follow-up: Tarmac::delete()). The fake parser types are the facade's own fakeParser() signature. |
| 2026-12-18 | 2026-12-18-1321-almanac-v0-1-document-library-with-hybri | errors/exceptions (with spec AC 65: validation failures are protocol errors) | MCP validation failures come back as isError tool results | laravel/mcp 1.4's ToolInvoker turns a ValidationException into a tool result; there is no hook to raise a protocol error instead. |
