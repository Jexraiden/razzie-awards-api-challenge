# Runnable local application — TASKS

**Status:** Approved by the project owner. **Sources:** [SPEC](SPEC.md), [PLAN](PLAN.md), and [Stage 1 plan](../../docs/engineering/compose-and-ci-stage-plan.md).

Execute in order. For each task, record changed files, commands, results, and checks that could not run. Task completion does not constitute stage review approval.

| Task | Work and prerequisite | Completion evidence | SPEC criteria |
| --- | --- | --- | --- |
| T01 — Scaffold | Create fresh production Laravel application in `app/`, Composer lockfile, and selected test and quality tools. | Installed versions and successful bootstrap; no experiment diagnostics copied. | AC01, AC07 |
| T02 — Import and lifecycle | After T01, implement complete CSV validation, worker import into SQLite in memory, connection-loss detection and reconstruction, and safe errors. | Integration results for supplied, alternative, and invalid CSVs; recovery responses and logs. | AC02, AC04–AC07 |
| T03 — HTTP resources | After T02, implement `GET /api/movies` and the readiness route. | Imported records, repeated consistent responses, readiness after import, and safe errors. | AC03, AC04, AC06 |
| T04 — Local container | After T01–T03, add Dockerfile and root Compose service with loopback HTTP, readable CSV, worker startup, and health check. Apply `docker-practices`. | Clean build, healthy start, image and Compose validation commands and exit codes. | AC01, AC02, AC04 |
| T05 — Runtime verification | After T04, exercise real HTTP requests, worker restart, invalid startup, and controlled connection loss and recovery. Keep test controls out of production API. | HTTP results, container state, logs, and any unreproduced scenario. | AC03–AC06 |
| T06 — Quality and instructions | After T04–T05, run integration tests, Pint check, and PHPStan/Larastan level 5 through the container. Update README and TRD with verified commands. | Check results and commands matching successful execution. | AC07, AC08 |
| T07 — Independent review handoff | After T01–T06, submit scope, diff or commit identity, implementation report, commands, results, and limits to a separate reviewer. | Pass or Fail report under the [review contract](../../docs/engineering/review-contract.md); changed commits require renewed review. | AC01–AC08 |
