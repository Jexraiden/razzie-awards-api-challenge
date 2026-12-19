# Handoff — S08 SQLite Connection Recovery

## Purpose and outcome

This handoff explains the S08 failure, the experimental fix, and why it was introduced. It is a record of the connection-lifecycle work only. [Technical Spike 001](../spikes/001-sqlite-in-memory.md) is the source of truth for scenario status and acceptance criteria; the [experiment README](../../experiments/sqlite-octane-frankenphp/README.md) records commands and observations. The [ADR](../adr/001-octane-sqlite-in-memory.md) remains proposed.

S08 initially failed and passed after the recovery change in the tested Docker environment. This does not by itself approve the production architecture.

## Why the first implementation failed

The serving worker creates its schema and imports the CSV during Octane's `WorkerStarting` event. SQLite `:memory:` belongs to one connection. The diagnostic route `/probe/disconnect` deliberately called `DB::disconnect('sqlite')` without stopping that worker. The next request reopened a fresh, empty in-memory database; `WorkerStarting` did not run again, so querying `movies` returned HTTP 500. Normal worker recycling is different: a replacement worker runs `WorkerStarting` and imports before serving.

## What changed and why

- The schema creation and CSV import were extracted into `App\Support\SpikeDatabase` so startup and recovery use the same validation and loading path. The CSV is read and validated before database writes; schema creation and inserts run in a transaction on the current SQLite connection.
- `App\Http\Middleware\EnsureSpikeDatabase` runs before dynamic HTTP handling. It checks whether `movies` exists on the current connection. If the table is missing, it rebuilds the database from the configured CSV before allowing the route to run. This avoids importing on every request while covering a recreated connection.
- If the check or import fails, the middleware reports the error and returns HTTP 503 with `{"error":"Database initialization failed"}`. It does not pass a partially initialized database to the route. Initialization and recovery events record worker ID and row count for attribution.

The approach relies on the CSV remaining available and on the application being read-only. The pre-request table check adds a database metadata query to every dynamic request. It detects the lost-schema case exercised by S08; table existence alone does not prove complete data integrity.

## Observed verification

- With one worker, GET `/probe`, GET `/probe/disconnect`, then GET `/probe` returned 200, 200, 200. The final response contained four rows and four winners under the same worker ID; the event file recorded `recovered` once.
- With two workers, a bounded batch of 16 simultaneous probes returned complete data across two worker IDs. After disconnecting one observed worker, subsequent probes served complete data and its recovery event was recorded.
- With the recovery CSV temporarily invalid, the next probe returned 503 without data. After the fixture was restored, the same worker returned 200 with complete data. The fixture's original SHA-256 was restored: `249e971c9f31a2fd5f8d645e8b701099e76d5f492ba3396d5203bb4e6f9bd20e`.
- Five normal local requests after the change took 2.80–3.08 ms by curl `time_total`. This is an informal sample, not a controlled performance comparison.

## Review notes

The experiment README still contains a historical S08 table row marked `Fail`; its following paragraph describes the passing retest. Interpret that row as the **pre-fix observation**, not the current S08 verdict. The diagnostic disconnect route, worker IDs, and event logging are experiment tools and must not be carried into the production API. Before accepting the ADR, review the per-request check cost, CSV availability, and whether table existence is a sufficient readiness signal for the final data model.
