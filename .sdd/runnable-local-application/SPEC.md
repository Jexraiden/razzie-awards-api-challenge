# Runnable local application — SPEC

**Status:** Approved by the project owner.

**Sources:** [Stage 1 plan](../../docs/engineering/compose-and-ci-stage-plan.md), [challenge requirements](../../docs/requirements/challenge.md), [TRD](../../docs/trd.md), [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md), and [system design](../../docs/system-design-challenge.md).

## Goal and boundaries

Provide a reproducible local application that starts through Docker Compose, imports the selected movie CSV into each serving worker's SQLite database in memory, and proves the imported data is available through a real HTTP request.

This slice includes the minimum read-only API behavior needed to demonstrate imported data, startup and connection recovery, integration tests, and verified local run instructions. It excludes the award-interval calculation, the remaining API resources, CI, a production deployment image, and experimental diagnostic routes.

## Acceptance criteria

| ID | Observable result | Source |
| --- | --- | --- |
| AC01 | A clean checkout can build and start the local application through Docker Compose without an external database. | Stage 1; challenge |
| AC02 | Each serving worker imports the complete selected CSV into its own SQLite database in memory before serving data. The original CSV remains unchanged, and an alternative CSV can be selected for testing. | ADR 001; TRD; system design |
| AC03 | A real read-only HTTP request returns data from the selected CSV. Repeated requests remain consistent while the data and worker remain unchanged. | Stage 1 |
| AC04 | The service reports healthy only after complete initialization. Missing or invalid startup input cannot produce a healthy service serving partial data. | Stage 1; ADR 001 |
| AC05 | After worker restart, the worker rebuilds its database and serves the complete selected dataset. | Stage 1; ADR 001 |
| AC06 | After connection loss, the next dynamic request rebuilds before returning data. Failed rebuilding returns JSON HTTP 503 without internal details or partial data, and logs the cause. | ADR 001; TRD |
| AC07 | Integration tests exercise the supplied CSV and a meaningful alternative dataset. Real HTTP checks exercise Compose and lifecycle behavior. No unit tests are introduced. | Stage 1; challenge; TRD |
| AC08 | The README contains executed setup, run, test, and troubleshooting commands. The implementation report records results and limits for independent review. | Stage 1; review contract |
