# Quality Gates

The stage plan selects relevant checks from this matrix and states why any check is inapplicable. The corrected workflow passed its local Compose checks and a GitHub Actions code PR. The documentation-only, mixed, and deliberately failing PRs exercised the workflow currently on `main`. The failing test failed `PR quality gate` and left its PR blocked by the required check. See the [CI verification record](pull-request-ci-verification.md).

| Control | Local reviewer | Pull request CI | Owner |
| --- | --- | --- | --- |
| Stage scope and requirement traceability | Inspect diff and acceptance criteria | No automated substitute defined | Assess intended scope |
| Integration tests with supplied CSV and meaningful alternative datasets | Run and inspect failures | Run automatically | Review evidence |
| API response contract and tie handling | Inspect integration results and code | Run applicable integration tests | Review behavior if needed |
| Startup import and in-memory lifecycle | Run real runtime checks when affected | Run reproducible checks where CI environment permits | Review evidence and limits |
| Formatting and static analysis | Run when configured | Run the same configured commands | Review exceptional findings |
| Documentation and run instructions | Verify changed commands and claims | Run mechanical checks when available | Assess clarity |
| Accepted architectural decisions | Inspect relevant changes against ADRs | No automated substitute defined | Decide any proposed change to an ADR |
| Pull request and merge | No authority | Report check status | Decide merge |

The local reviewer returns Fail when a mandatory applicable check fails, cannot run, or lacks enough evidence. CI failure blocks merge consideration until corrected. A green CI result does not override a failed local review or the owner's decision.

The [challenge requirements](../requirements/challenge.md) require integration tests only. New test strategy must preserve that constraint. The accepted [SQLite lifecycle ADR](../adr/001-octane-sqlite-in-memory.md) governs worker initialization and recovery.
