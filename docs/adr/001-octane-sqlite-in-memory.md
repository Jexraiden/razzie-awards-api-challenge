# ADR 001 — Octane Worker SQLite In-Memory Lifecycle

**Status:** Accepted

**Date:** December 18, 2026

## Context

The challenge requires CSV import at startup and an embedded database strictly in memory. The completed [technical spike](../spikes/001-sqlite-in-memory.md) tested Laravel Octane with FrankenPHP and SQLite `:memory:`. Each worker owns an independent database. A worker restart successfully imports before serving requests, but closing its database connection while the worker remains active destroys that database.

## Decision

Use one SQLite in-memory connection per serving worker. Initialize schema and CSV data during `WorkerStarting`. Before dynamic request handling, verify the schema exists on the current connection; if it does not, rebuild from the configured CSV before allowing the request to proceed. If reconstruction fails, log the cause and return HTTP 503 without serving partial data. Keep the source CSV available and unchanged. Do not expose experiment diagnostic routes or worker identifiers in the production API.

## Evidence

The spike observed successful clean startup, repeated requests, recycling, dataset changes, invalid startup input, multiple workers, and bounded concurrency. A deliberate connection close initially caused HTTP 500. With pre-request recovery, the next request returned the complete data set in the same worker; a failed recovery returned HTTP 503 and succeeded after the CSV was restored. See the [evidence summary](../../experiments/sqlite-octane-frankenphp/evidence/summary.md) for versions, commands, checksums, and observed values. This is evidence in the tested Docker environment, not a general deployment guarantee.

## Alternatives and consequences

- Keeping the connection open without recovery is simpler but failed the deliberate connection-loss scenario.
- A file-backed SQLite database would survive a connection close but violates the in-memory requirement.
- Reimporting on every request would avoid stale databases but adds unnecessary work and changes the intended startup lifecycle.
- The proposed schema check adds one database metadata query per dynamic request and requires the CSV to remain readable. The isolated sample was 2.80–3.08 ms per request; a controlled performance comparison was not performed.
- A release should keep a fixed, readable CSV version available to every worker. Changing the CSV in place while workers serve can produce inconsistent replicas.
- Table existence detects the lost-schema case tested here but does not prove full data integrity. Production readiness must require a completed import, and the final integration tests must verify the challenge's results with the supplied and alternative datasets.
- The experiment's diagnostic endpoints, worker IDs, and event logging are not part of the production API.

The project owner accepted this architecture on December 19, 2026, based on the completed spike and its documented limits.
