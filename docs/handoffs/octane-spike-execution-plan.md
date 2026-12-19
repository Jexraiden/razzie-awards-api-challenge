# Handoff — Octane Spike Execution Plan and Environment Access

## Purpose and source of truth

This handoff records the observations and execution proposal discussed on December 18, 2026, so an agent with suitable environment access can resume the work. It is a snapshot, not a second specification. Follow [Technical Spike 001](../spikes/001-sqlite-in-memory.md) for the canonical hypotheses, scenario order, acceptance criteria, early exit, evidence requirements, and timebox. Follow the [challenge requirements](../requirements/challenge.md) for mandatory product constraints. All project artifacts must be in English, as required by `AGENTS.md`.

## Current state observed in this chat

- The repository was on `main` when inspected. No spike implementation, Laravel application, runtime test, or ADR was created or executed in this chat.
- The experimental directory contains only its planning README. The spike document says `Status: Proposed`, `Execution: Pending`, and `Architecture decision: Pending`.
- `docker compose version` returned `v5.8.1`. `docker info --format '{{.ServerVersion}}'` failed with `permission denied while trying to connect to the docker API at unix:///var/run/docker.sock`. This establishes a Docker daemon access problem in the current agent environment, not that Docker is unavailable to the project or to another agent. No escalation was requested in this planning chat.
- `docs/handoffs/` appeared as untracked in `git status --short` before this handoff was created. Preserve existing work there; do not assume these files are committed.
- The existing source CSV at `data/raw/Movielist.csv` is authoritative and must remain unchanged.

## Decisions already recorded in project documentation

- PHP and Laravel are selected. Laravel Octane is selected for validation, while FrankenPHP in Docker is the proposed server for the experiment. An embedded SQLite database strictly in memory is required by the challenge.
- The approved isolation strategy is the `spike/sqlite-octane-frankenphp` branch plus `experiments/sqlite-octane-frankenphp/`. Experimental code is separate from production code; reuse requires a later decision.
- Run the real HTTP lifecycle experiment in Docker first, with one worker. Use an existing compatible image if practical; add an experimental Dockerfile only if needed. Do not build a production image during the spike.
- The investigation targets an initial one-worker answer within 30–45 minutes, reassesses at 90 minutes, and is capped at two hours. Stop this candidate early if startup initialization, repeated requests, or recycling fails structurally.
- The spike result can be `viable candidate`, `rejected candidate`, or `inconclusive`. A viable result does not itself approve the architecture. The owner reviews a proposed ADR after the evidence is collected.

These are documented project decisions and constraints, not newly accepted runtime findings.

## Execution proposal discussed in this chat

1. Confirm Docker daemon access in the intended environment. If access is denied, use the environment's normal approval or permissions mechanism. A host run may help diagnosis but cannot prove the required Docker behavior; mark that criterion inconclusive until it is observed in Docker.
2. Check compatibility before choosing and pinning PHP, Laravel, Octane, FrankenPHP, SQLite, image, and dependency versions. Keep the lockfile, configuration, image reference, and exact commands with the experiment. Do not infer version numbers from old documentation examples.
3. Define independently inspected expectations for a small synthetic CSV, a changed synthetic CSV, and invalid input before implementing the probe. Independently count rows in the supplied CSV. Keep the supplied CSV unchanged and make its path configurable.
4. Create a minimal isolated Laravel application and an experimental HTTP diagnostic endpoint that reads the imported data. Record worker identity and initialization events in experimental evidence so the observations can be attributed to workers. The endpoint and diagnostics are not the final API contract.
5. Initialize schema and import during the serving worker lifecycle, before that worker answers requests. Select the exact hook after inspecting the installed Octane version and its database listeners. A separate Artisan migration or import process cannot initialize a worker's private SQLite `:memory:` database.
6. Run S01 (clean start), S02 (repeated requests), and S05 (recycle and restart) with one worker first. If all pass, run S06 (dataset change), S07 (invalid input), S03 (multiple workers), S04 (bounded concurrent requests), and S08 (forced connection loss and normal disconnect behavior), as specified in the canonical spike.
7. Save sanitized startup logs, HTTP statuses and bodies, configuration, fixture checksums, worker events, expected and observed results, and scenario verdicts. Update the canonical spike with results, limitations, and conclusion. Prepare an ADR with status `Proposed` for owner review.

The technical reason for the experiment is SQLite's connection lifetime: each `:memory:` connection has a distinct database, which ceases to exist when the connection closes. A long-lived Octane worker alone does not prove the same live connection is used for import and requests. See the [SQLite documentation](https://www.sqlite.org/inmemorydb.html), [Laravel Octane documentation](https://laravel.com/docs/octane), and [FrankenPHP Laravel integration documentation](https://frankenphp.dev/docs/laravel/). Confirm behavior in the selected installed versions.

## Approval boundaries

- **Pending in this chat:** The owner requested a detailed plan to review and approve, then requested this handoff. The owner has not explicitly approved executing the proposed spike in this chat. The next agent should obtain or identify that authorization before treating this discussion as an execution go-ahead.
- **Implementation details within an approved spike:** Fixture contents, a diagnostic route, reversible configuration, exact compatible versions, and routine experimental commands can be chosen and documented by the executing agent. They are not separate architecture approvals.
- **Later owner review:** Accepting the runtime and worker initialization strategy in an ADR requires review of the recorded evidence and trade-offs. Extending the two-hour timebox or changing the documented direction after a blocker also requires owner alignment.

Do not claim that the runtime works until the required scenarios have HTTP and lifecycle evidence. Do not turn this experiment into the production API, comprehensive benchmarking, deployment, or final endpoint and data-model design. The challenge allows integration tests only.
