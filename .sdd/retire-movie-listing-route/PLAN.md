# Retire the movie listing route — PLAN

**Status:** Approved by the project owner.

**Sources:** [SPEC](SPEC.md), [PRD 002](../../docs/prds/002-retire-movie-listing-route.md), [TRD](../../docs/trd.md), [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md), [quality gates](../../docs/engineering/quality-gates.md), and [review contract](../../docs/engineering/review-contract.md).

## Approach and affected interfaces

Comment out the `/movies` route registration in `app/routes/api.php`, with a short English comment explaining that it is retained for possible reactivation. Keep `MovieIndexController` and its supporting code. Do not register an alias or replacement route.

Replace the integration tests that require movie listing responses with assertions that the unfiltered route and both supported `winner` query forms return HTTP 404. Preserve applicable readiness and recovery coverage by exercising the existing readiness or producer award intervals routes. Retain the producer interval tests for the supplied CSV and alternative datasets.

Remove the three movie listing requests from CI's live HTTP step. Keep its readiness and producer interval checks. Update the README to describe only the available public query and readiness route.

## Decisions and failure modes

Laravel's `/api` prefix makes the commented `/movies` registration correspond to the retired `/api/movies` URL. Check 404 responses with a healthy application so a database recovery failure does not obscure the route result. No CSV, schema, interval calculation, or worker lifecycle changes are needed. Historical implementation reports and prior SDD slices remain records of earlier behavior.

## Verification and review

Run the full integration suite, Pint check, and PHPStan through the configured Compose commands. Inspect the route registration and README, confirm CI contains no live `/api/movies` request, and verify the producer interval response. Hand the diff and observed check results to the independent reviewer under the local review contract.
