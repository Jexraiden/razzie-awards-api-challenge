# Runnable local application — PLAN

**Status:** Approved by the project owner. **Predecessor:** [SPEC](SPEC.md).

## Approach

Create a fresh production Laravel application in `app/`. Use the experiment only as evidence, without copying diagnostic routes or treating its lockfile as production. Use a configured CSV path and SQLite `:memory:`; keep the original CSV unchanged.

Provide one Compose service for local use. Its image contains the PHP extensions and Composer dependencies needed by Octane with FrankenPHP. Expose HTTP on a loopback port, make the CSV readable, start serving workers, and check readiness against a response requiring completed import. Use the same service for later CI checks.

## Interfaces and lifecycle

- `GET /api/movies` returns imported movie records as JSON. It is a real read-only resource; award calculations are outside this slice.
- A readiness route succeeds only after complete import and access to the dataset. It exposes no worker IDs, internal errors, or experiment state.
- At worker startup, validate the complete CSV, build the in-memory schema, and import before serving data, following the system design's CSV contract.
- Before dynamic data requests, verify the current connection has the expected schema. Rebuild after connection loss. Log failures and return JSON HTTP 503 without partial data or internal details.

## Verification and dependencies

Run PHPUnit integration tests with the supplied CSV, an alternative fixture, and invalid input. From a clean checkout, build and start Compose, wait for health, request data twice, restart a worker, and request data again. Test failed startup and failed recovery through a controlled fixture; keep any mechanism inducing connection loss out of the production API. Run Pint and PHPStan/Larastan at level 5. Record observed commands and results, then update README and TRD with verified instructions and installed versions. A separate reviewer repeats applicable checks.

Complete scaffold and CSV lifecycle before readiness and HTTP checks. Changing selected interface paths later requires updating SPEC and tests. CI depends on verified Compose commands and is the next stage. No external database, production deployment image, or full award-interval response is included.
