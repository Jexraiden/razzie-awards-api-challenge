# Spike Evidence Summary — December 18, 2026

## Environment and inputs

- Docker daemon: 29.10.2; Compose: v5.8.1.
- Container PHP: 8.4.29; Laravel Framework: v13.48.0; Laravel Octane: v2.28.0 (locked in `app/composer.lock`). FrankenPHP base image: `dunglas/frankenphp:php8.4`; experimental Dockerfile adds `pcntl`.
- Runtime: FrankenPHP HTTP on port 8088, SQLite `:memory:`, one worker unless a scenario states two. Experimental diagnostic healthcheck points to `/probe`; after correcting the inherited check, Docker reported `healthy`.
- Inputs: `small.csv` SHA-256 `249e971c9f31a2fd5f8d645e8b701099e76d5f492ba3396d5203bb4e6f9bd20e`; `changed.csv` `68e4c0933de6f08cef6ee385b3162a3f4f07489a8fb3f136649bde5a9e937b02`; `invalid.csv` `b70c8f34ad1e49fe2dd22275f5a7bc72e898bfb9f9b28abf1ad14f4d7f93aaed`; original `Movielist.csv` `df5e4a3ae2c7aeaf67d0cbf1ad39407d07d4b8ebaf538a0af436292a0c7855b1`.

## Reproduction and observed HTTP results

Run commands from the repository root. For each configuration change, run `docker compose -f experiments/sqlite-octane-frankenphp/compose.yaml up -d --force-recreate`, setting `SPIKE_CSV`, `SPIKE_WORKERS`, or `SPIKE_MAX_REQUESTS` as specified. Request `http://127.0.0.1:8088/probe` with GET. Use `docker compose -f experiments/sqlite-octane-frankenphp/compose.yaml logs` for startup failures and `app/storage/logs/spike-events.log` for worker initialization events.

| Scenario | Input and configuration | Expected | Observed |
| --- | --- | --- | --- |
| S01/S02 | small, one worker | 4 rows and 4 winners on first and repeated requests | HTTP 200 and correct counts; one initialization per observed worker ID |
| S05 | small, one worker, `SPIKE_MAX_REQUESTS=3` | Replacement and restarted workers serve complete data | IDs `08d443fecf192061`, `1fd14b736b2273b3`, `812c8819a462d1d8` across seven requests; all returned 200 and correct counts. Restart produced ID `82692c02c8c475c5` and a complete first response. |
| S06 | changed, then original CSV | 2/1, then 206/42 rows/winners | HTTP 200 with 2/1 and 206/42. Original checksum unchanged. |
| S07 | invalid, then missing CSV | Explicit startup failure; no partial successful response | FrankenPHP reported repeated worker startup failure; HTTP connection refused. |
| S03/S04 | small, two workers, 16 simultaneous GETs | Both workers and all requests return 4/4 | IDs `e6ea4191175957a9` and `8b8ea66cc9a16f4d`; all 16 returned HTTP 200 and 4/4. |
| S08, before fix | small, one worker; GET `/probe/disconnect`, then `/probe` | Observe loss | HTTP 200 for disconnect, then HTTP 500: recreated in-memory connection lacked schema. |
| S08, after fix | small, one worker; same sequence | First next request recovers | HTTP 200, then 200; same worker ID `9c8e8af52421c381`, 4/4, one `recovered` event. Recovery also observed in a two-worker run. |
| S08, failed recovery | Temporarily invalid small CSV after disconnect | No partial successful response | HTTP 503 with `{"error":"Database initialization failed"}`; after restoring CSV, same worker returned HTTP 200 and 4/4. |

The event log contains the corresponding `initialized` and `recovered` records. It is a local generated log, not part of the source artifact. Five normal GET requests after the fix took 2.80–3.08 ms by curl `time_total`; this informal sample is not a throughput or controlled overhead benchmark.
