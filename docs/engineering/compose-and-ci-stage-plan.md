# Compose and CI implementation stages

This plan is the handoff for two sequential, bounded implementation stages. The [challenge requirements](../requirements/challenge.md), [TRD](../trd.md), [ADR 001](../adr/001-octane-sqlite-in-memory.md), [agent workflow](agent-workflow.md), and [review contract](review-contract.md) govern both stages. The isolated experiment is evidence, not production code. Record agent interactions as required by the challenge.

## Stage 1: runnable local application

**Deliver:** Scaffold the production Laravel application in `app/` with PHP 8.4, Laravel 13, Octane, FrankenPHP, Composer lockfile, PHPUnit, Pint, and PHPStan with Larastan at level 5. Add a production-application Dockerfile and root Compose configuration for local development. The Compose service builds the application, mounts or packages the authoritative CSV read-only, uses SQLite `:memory:`, starts serving workers, exposes a loopback HTTP port, and has a health check that proves complete initialization. Do not add an external database, experiment diagnostics, or a deployment image contract.

Implement the smallest real read-only API resource needed to prove that a serving worker imported the configured CSV. Follow ADR 001: initialize each worker at startup, check the live connection before dynamic requests, reconstruct after connection loss, and return JSON HTTP 503 on failed reconstruction without exposing internal details. Keep the CSV path configurable for alternative integration datasets. The full award-interval calculation and remaining API resources belong to later stages.

**Acceptance:** A clean checkout can build and start with Compose; a real HTTP request returns data from the supplied CSV and repeated requests remain consistent. Invalid or unavailable input cannot produce a healthy service or a successful partial response. Demonstrate a worker restart and connection-recovery behavior through real HTTP where a safe test fixture permits. Run integration tests through the Compose service using the supplied and at least one meaningful alternative CSV. Use integration tests only. Record the exact commands, exit codes, HTTP results, and environment in the implementation report; do not infer success from the experiment.

**Documentation:** Replace the README's stale proposed-spike status with verified setup, run, test, and troubleshooting commands after executing them. Update the TRD's container test command and any stack details that differ from the plan. Never claim an unexecuted command works.

**Review:** A separate reviewer checks the current diff and commit, repeats applicable Compose and HTTP checks, and issues Pass or Fail under the review contract. A changed commit invalidates Pass. The owner assesses the report before authorizing a PR.

## Stage 2: pull request CI

**Prerequisite:** Stage 1 has a recorded reviewer Pass and a working Compose service. Resolve Stage 1 failures before configuring CI around it.

**Deliver:** Add a GitHub Actions pull request workflow that checks out the repository, builds the same Compose service, runs application integration tests, Pint in check mode, and PHPStan/Larastan at level 5 inside that service, then starts the runtime and performs a real HTTP readiness and data check. Use bounded waits and fail the job on a failed build, test, quality check, unhealthy service, unexpected HTTP response, or timeout. Print relevant service logs on failure and stop Compose at job end. Avoid secrets and deployment steps.

**Acceptance:** The documented local commands and CI commands use the same Compose service and return the same pass/fail meaning. Verify a successful workflow run on a PR and a deliberately failing applicable check on a test branch or controlled change; record links or logs as evidence. Configure the required GitHub branch check only when repository permissions permit, and report plainly if that administrative setting remains pending. CI runs after the agent review and before the owner's manual merge review; it does not replace either review.

**Documentation:** Update the README with verified commands and CI behavior, the TRD with the exact container check commands, and [quality gates](quality-gates.md) with the checks actually enforced. Record any check that cannot run and why; do not label it green.

## Shared handoff and exclusions

For each stage, the implementation agent reports changed files, requirement traceability, commands and observed results, and limitations. The reviewer independently validates that evidence and the diff. No production deployment, scaling target, complete award-interval API, or continuous deployment is included in these stages. If the installed versions or runtime behavior differ from the TRD, stop and reconcile the documented choice before treating the stage as accepted.
