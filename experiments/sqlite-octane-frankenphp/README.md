# SQLite In-Memory and Octane Experiment

**Status:** Completed as a viable candidate in the tested environment. Architecture accepted in [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md).

This directory contains the Laravel Octane/FrankenPHP experiment. See [Technical Spike 001](../../docs/spikes/001-sqlite-in-memory.md) for the hypotheses, scenarios, acceptance criteria, and evidence.

The isolated application is in `app/`. The experimental Dockerfile adds `pcntl`, which the base FrankenPHP image lacks and Octane requires for its signal handlers. The base image already provides `pdo_sqlite` and `sqlite3`. The serving worker imports the selected CSV into SQLite `:memory:` on Octane's `WorkerStarting` event. The `/probe` endpoint reports worker PID, row count, and winner count; it is not a production API contract.

Run `docker compose -f experiments/sqlite-octane-frankenphp/compose.yaml up -d --build` from the repository root, then request `http://127.0.0.1:8088/probe`. Use `SPIKE_CSV`, `SPIKE_WORKERS`, and `SPIKE_MAX_REQUESTS` to vary the input and lifecycle. The supplied CSV is mounted read-only at `/source/Movielist.csv` and remains unchanged.

Observed on December 18, 2026: with `fixtures/small.csv`, the first HTTP request returned status 200 and four rows/four winners. Five subsequent sequential requests returned the same counts. With `SPIKE_MAX_REQUESTS=3`, seven requests returned worker IDs `08d443fecf192061` (requests 1–3), `1fd14b736b2273b3` (4–6), and `812c8819a462d1d8` (7); all returned status 200 and four rows/four winners. The initialization event file at `app/storage/logs/spike-events.log` recorded one import for each observed worker ID. After `docker compose -f experiments/sqlite-octane-frankenphp/compose.yaml restart`, the first response returned status 200, worker ID `82692c02c8c475c5`, and four rows/four winners. The PID remained 15 across worker generations, so worker ID is required for attribution. These observations support S01, S02, and S05 for the synthetic fixture.

Further observations on December 18, 2026 (HTTP requests to `http://127.0.0.1:8088/probe`):

| Scenario | Configuration and command | Observed result | Verdict |
| --- | --- | --- | --- |
| S06 | `SPIKE_CSV=/fixtures/changed.csv docker compose -f experiments/sqlite-octane-frankenphp/compose.yaml up -d --force-recreate` | 200, 2 rows, 1 winner | Pass |
| S06 | Same command with `SPIKE_CSV=/source/Movielist.csv` | 200, 206 rows, 42 winners. Original SHA-256 before and after: `df5e4a3ae2c7aeaf67d0cbf1ad39407d07d4b8ebaf538a0af436292a0c7855b1`. | Pass |
| S07 | Same command with `/fixtures/invalid.csv`, then `/fixtures/missing.csv` | Neither instance served HTTP; malformed input produced worker startup failure in container logs. | Pass |
| S03/S04 | `SPIKE_WORKERS=2 docker compose -f experiments/sqlite-octane-frankenphp/compose.yaml up -d --force-recreate`; 16 simultaneous GET requests to `/probe` | All 16 returned 200, 4 rows, 4 winners; worker IDs `e6ea4191175957a9` and `8b8ea66cc9a16f4d` were observed. | Pass |
| S08 before recovery change | Restart with defaults; GET `/probe`, GET `/probe/disconnect`, then GET `/probe` | 200 with 4 rows, 200 disconnected, then 500. The reopened SQLite connection had no table. | Historical failure; see passing retest below |

The `/probe/disconnect` route is an isolated destructive diagnostic. Its first test exposed an HTTP 500 after disconnect. The revised experiment checks the schema before each dynamic request and uses the same importer for startup and recovery. With one worker, GET `/probe`, GET `/probe/disconnect`, GET `/probe` returned 200, 200, 200; the final response had four rows/four winners and the same worker ID `9c8e8af52421c381`. The event file recorded one `recovered` event for that worker. With two workers, 16 simultaneous GET requests all returned 200 with four rows/four winners across IDs `b3ee55a50112edb3` and `027f4e813d9137e7`; after disconnecting the former, eight subsequent probes returned complete data and its recovery event was recorded. With one worker, a temporarily invalid header in `small.csv` during recovery caused HTTP 503 with `{"error":"Database initialization failed"}`; after restoring the fixture, the same worker ID `0f913201468c4272` returned 200 and complete data. The fixture checksum after restoration was `249e971c9f31a2fd5f8d645e8b701099e76d5f492ba3396d5203bb4e6f9bd20e`. Five normal probes after the change took 2.80–3.08 ms each by curl `time_total`, an informal local sample. The diagnostic routes must not enter the production API.

The [evidence summary](evidence/summary.md) records versions, fixture checksums, commands, expected and observed outcomes, and limitations. The experimental Docker healthcheck now targets `/probe`; the inherited image check incorrectly targeted Caddy's inactive admin port. The corrected container reached `healthy`. Keep `data/raw/Movielist.csv` unchanged; this experimental application is not production-ready.
