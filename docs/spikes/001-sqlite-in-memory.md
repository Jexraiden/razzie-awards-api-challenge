# Technical Spike 001 — SQLite In-Memory Lifecycle with Laravel Octane and FrankenPHP

**Status:** Completed — viable candidate in the tested environment

**Execution:** Completed December 18, 2026

**Architecture decision:** Accepted on December 19, 2026 ([ADR 001](../adr/001-octane-sqlite-in-memory.md))

## Objective

Determine whether a PHP application using Laravel, Octane, FrankenPHP, and SQLite in memory can load the supplied CSV at startup and serve consistent read-only HTTP responses through connection changes, concurrent requests, and worker recycling. The outcome will inform the runtime and database lifecycle ADR; this document does not approve the architecture.

## Background and context

The [challenge requirements](../requirements/challenge.md) require CSV import when the application starts, an embedded in-memory database, and integration tests only. The [project context](../project-context.md) proposes the stack. An SQLite in-memory database belongs to a database connection. A long-lived worker does not by itself establish that the import and request paths retain the same connection. This behavior needs observation in the selected versions and runtime configuration.

## Scope

- Run an isolated PHP/Laravel experiment in [`experiments/sqlite-octane-frankenphp/`](../../experiments/sqlite-octane-frankenphp/README.md).
- Perform the experiment on the dedicated `spike/sqlite-octane-frankenphp` branch. Keep its application, fixtures, commands, and sanitized evidence in the experiment directory. Bring the reviewed findings and ADR back to `main`; decide separately whether any experimental code is suitable for production.
- Start with a small synthetic CSV, then check loading the original CSV without changing it.
- Test real HTTP requests with one and multiple workers, concurrent requests, recycling, restarts, and connection recreation.
- Capture enough configuration, commands, logs, and responses to reproduce each observation.

## Out of scope

Production API implementation, final endpoint and data-model design, comprehensive performance benchmarking, deployment, and a final ADR before results exist. The experimental implementation must not be presented as production code. No unit tests are planned because the challenge permits integration tests only.

## Architectural uncertainty and hypotheses

| ID | Hypothesis to test |
| --- | --- |
| H01 | Laravel, Octane, FrankenPHP, and SQLite in memory run together in the intended environment. |
| H02 | Each serving worker can initialize its schema and CSV data automatically before serving requests. |
| H03 | Consecutive requests served by the same worker see the same initialized data. |
| H04 | Multiple workers' independent databases are initialized and return equivalent data. |
| H05 | Concurrent HTTP requests return consistent data without database errors. |
| H06 | Recycling or restarting a worker reconstructs the data before that worker serves requests. |
| H07 | Initialization can deterministically reconstruct the database from the CSV, including the supplied dataset. |
| H08 | Closing, purging, or recreating a connection has observable, predictable consequences and a viable recovery path. |

## Proposed test environment

Run the decisive HTTP lifecycle checks with Octane and FrankenPHP inside Docker in the intended WSL2 environment. Start with an existing compatible image and the smallest reproducible container configuration. Add an experimental Dockerfile inside the experiment directory only if the image needs extensions or setup that cannot be expressed simply; do not build the production image during this spike. If Docker is unavailable, a host run may diagnose the issue but cannot establish that the intended containerized runtime works. Mark that criterion inconclusive. Record the actual host and container environment, PHP, Composer, Laravel, Octane, FrankenPHP, SQLite, Docker, image reference, and dependency versions at execution time. Pin the versions used in the experiment and retain the lockfile and runtime configuration with the experimental files. Do not choose version numbers from this proposal without checking compatibility during setup.

Use a dedicated directory for the application, synthetic fixtures, commands or scripts, and sanitized evidence. Keep the original CSV at `data/raw/Movielist.csv` unchanged; make its location configurable for the experiment. Record worker count, recycling threshold, database settings, and any Octane listeners or connection-disconnect behavior. The database must be in memory: verify configuration and inspect for accidental file-backed database creation. A separate CLI migration process cannot establish a worker's private in-memory database; initialization must be tested in the serving lifecycle.

Before running the application, create a small synthetic fixture with at least two distinct producers with repeat wins, a changed fixture, and invalid input. Record each fixture's expected row count and probe result by inspection, independently of the implementation. For the supplied CSV, confirm complete loading with an independently checked row count; full award-interval correctness belongs to later API integration tests. The HTTP endpoint and response shape used for lifecycle probes may be experimental; document them in the evidence so they are not confused with the final API contract. Any diagnostic worker or connection identifiers must remain outside the production response contract.

## Execution order and early exit

Run S01, S02, and S05 with one worker in Docker first. These establish whether the basic lifecycle can work. Check the result as soon as these scenarios finish, targeting 30–45 minutes. If startup cannot initialize the worker, requests lose data, or recycling cannot restore it before serving traffic, record the failure and stop this candidate architecture. Do not spend the timebox on concurrency or multiple workers after such a blocker. If the basic lifecycle works, run S06 and S07, then the short S03, S04, and S08 probes. Use bounded requests sufficient to observe each event; do not turn this spike into a load test.

## Test scenarios

| Scenario | Hypotheses | Procedure and evidence | Pass condition |
| --- | --- | --- | --- |
| S01: clean start | H01, H02, H07 | Start from a clean experimental environment with the small CSV; capture configuration, startup logs, and first real HTTP response. | Startup requires no manual database import; the first served request sees the complete expected dataset. |
| S02: repeated requests | H03 | Send several sequential HTTP requests with one worker; compare responses and initialization events. | Responses match; initialization occurs for worker startup, not per request. |
| S03: multiple workers | H04 | Start at least two workers; observe each worker receiving requests and compare results and initialization records. | Every observed worker has complete data and equivalent responses. If worker attribution cannot be established, mark this scenario inconclusive. |
| S04: concurrency | H05 | Send a bounded batch of simultaneous real HTTP requests; capture status, response, and errors for each. | Every response matches the expected dataset and no database lifecycle error appears. |
| S05: recycle and restart | H06, H07 | Use a low request threshold to force recycling, then restart the server; record worker changes, initialization events, and responses before and after. | Replacement workers serve complete data without a persistent outage or manual recovery. |
| S06: dataset change | H07 | Stop the runtime, switch to a second synthetic CSV, restart, and compare with predeclared expected results; then repeat with the supplied CSV. | Results reflect the selected fixtures exactly; the supplied CSV has the independently checked row count; the original remains unchanged. |
| S07: invalid input | H02, H07 | Start with malformed or unreadable input; record startup and HTTP behavior. | Failure is explicit and observable; no partial or misleading successful response is served. |
| S08: connection lifecycle | H08, H03 | Check the chosen Octane configuration for normal connection-disconnect behavior. In the isolated experiment, deliberately close or purge the connection and observe the next real HTTP request. | The effect and next response are recorded. If connection loss is possible in normal operation, the worker recovers before a successful response; otherwise document why the forced action is outside the chosen lifecycle. |

For S03–S05, repeat enough requests to actually observe the intended worker or recycle event; request count alone is not proof. Record if a scenario cannot be exercised in the available environment.

## Acceptance criteria

The candidate architecture is viable only if S01–S07 pass in the intended Docker runtime, S08 records the forced-disconnection effect and demonstrates recovery if connection loss is possible in normal operation, the database remains strictly in memory, and the setup is reproducible within the timebox without disproportionate complexity. Every worker that serves traffic must have complete data; equivalent responses are sufficient for this read-only dataset even if workers hold independent database instances. No successful response may contain missing or partial data. A scenario that was not observed is **inconclusive**, not passed. A forced connection loss outside the normal configuration is a documented limitation, not automatically a blocker. If a required criterion fails, record the failure and reassess the architecture without changing the challenge requirements. If time expires with a required criterion inconclusive, record the candidate as unvalidated and decide whether one focused follow-up is justified before changing technology.

The spike concludes with one of three outcomes: **viable candidate** (all required criteria observed), **rejected candidate** (a required criterion fails or complexity is disproportionate), or **inconclusive** (evidence is missing). The project owner reviews the evidence and trade-offs before accepting the runtime and initialization strategy in an ADR. A viable spike is evidence for that decision, not approval by itself.

## Evidence collection

For each scenario, record the date, environment and pinned versions, exact command or script, relevant configuration, input fixture identifier or checksum, independently defined expected result, observed result, pass/fail/inconclusive status, and a link to sanitized logs or HTTP output. Capture HTTP status and response, initialization events, and worker identifiers where needed to establish which worker served a request. For S04–S05 record request count and concurrency level; for S08 record the connection action and the next response. Record any manual recovery, timeout, or unexpected import. Capture startup time and memory use only if readily measurable with the method and conditions stated. Redact tokens, personal data, and machine-specific secrets. Keep logs concise and sufficient for another engineer to repeat the observation.

Use one compact results row per scenario: `Scenario | Fixture and expected observation | Command/configuration | Observed HTTP/log evidence | Status | Evidence path`. Save raw evidence in the experiment directory. A passing row must link to the observation that proves its pass condition; a log statement alone does not prove HTTP availability.

The [evidence summary](../../experiments/sqlite-octane-frankenphp/evidence/summary.md) records the environment, inputs, commands, expected results, observations, and limitations. Generated worker events remain in the experiment's local log file.

## Timebox

Target an initial one-worker answer in 30–45 minutes; reassess progress after 90 minutes; cap the investigation at two hours. Allocate approximately 10 minutes to fixture expectations and commands, 20 minutes to container setup, 65 minutes to ordered scenarios, 15 minutes to evidence and conclusion, and 10 minutes to an ADR outline. These are estimates, not observed durations. Review S01, S02, and S05 as soon as they finish; a structural blocker triggers an early stop. If setup alone exceeds the early target, record the blocker and continue only while a decisive result remains plausible within the two-hour cap. Do not extend the timebox silently. If the result is inconclusive, identify the single smallest follow-up that could resolve it and estimate that work before proceeding.

## Results

S01, S02, and S05 passed in the isolated Docker experiment on December 18, 2026, using `fixtures/small.csv` (four rows, four winners), one worker, and a three-request recycle threshold for S05. Worker IDs changed after requests 3 and 6 while counts remained correct; the initialization event file recorded one import per observed worker ID. A container restart produced a new worker ID and a complete first response.

S06 passed for the changed fixture (two rows, one winner) and supplied CSV (206 rows, 42 winners). S07 passed for malformed and missing CSV paths: the worker could not start and no successful HTTP response was served. S03 observed two worker IDs, each with four rows and four winners. S04 sent 16 simultaneous HTTP requests; all returned the same expected counts across both workers.

S08 initially failed: after deliberate `DB::disconnect('sqlite')`, the next request returned HTTP 500 because the new in-memory connection had no schema. After adding a pre-request schema check and reuse of the startup importer, S08 passed: the first request after disconnection returned HTTP 200 with complete data and a `recovered` event for the same worker. Recovery also worked for an observed worker with two workers configured. With a temporarily invalid recovery CSV, the request returned HTTP 503 without partial data; restoring the fixture let the same worker recover and return HTTP 200. Commands and observations are in the [experiment README](../../experiments/sqlite-octane-frankenphp/README.md).

## Limitations

The diagnostic endpoint checks counts only, not final award-interval calculations. The concurrent batch was limited to 16 requests in this Docker environment. A local pass does not establish behavior in every deployment environment. Worker PIDs may be reused during FrankenPHP recycling, so worker IDs provide attribution. A schema check now runs on every dynamic request. Five normal HTTP requests after the change took 2.80–3.08 ms each by curl `time_total`; this is only a local sample, not a controlled before/after benchmark.

## Conclusion

The candidate is viable for the observed scenarios after adding pre-request recovery. S01–S08 now have passing observations, including controlled connection loss and failed recovery input. The project owner accepted the architecture on December 19, 2026, in ADR 001. Diagnostic routes and instrumentation must not enter the production API.

## Next steps

1. Use the accepted [ADR 001](../adr/001-octane-sqlite-in-memory.md) to finalize the TRD and optional system design before production implementation.
2. Implement the production API and integration tests separately from the experimental diagnostic application.

## Related documents

- [Challenge requirements](../requirements/challenge.md)
- [Project context](../project-context.md)
- [Experiment directory](../../experiments/sqlite-octane-frankenphp/README.md)
