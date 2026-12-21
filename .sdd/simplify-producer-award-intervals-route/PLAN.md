# Simplify producer award intervals route — PLAN

**Status:** Approved by the project owner.

**Sources:** [SPEC](SPEC.md), [PRD 001](../../docs/prds/001-simplify-producer-award-intervals-route.md), [TRD](../../docs/trd.md), [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md), [quality gates](../../docs/engineering/quality-gates.md), and [review contract](../../docs/engineering/review-contract.md).

## Approach and affected interfaces

Replace the registered interval route path with `/producer-award-intervals`, retaining the current controller, interval calculation, and JSON response. Do not register an alias for `/producers/award-intervals`. Keep `/movies` and its behavior unchanged.

Update interval integration requests to use the new URL while retaining their supplied-CSV, alternative-dataset, ties, ordering, and recovery assertions. Add an integration assertion that the retired URL returns HTTP 404. Update the invalid-CSV request in the movie integration suite to use the new URL.

Update the README to lead with the required interval query and identify `/api/movies` as auxiliary. Update the CI live HTTP check to request the new URL and verify HTTP 404 for the retired URL. Preserve earlier implementation reports and SDD slices as historical records of the contract tested in those stages.

## Dependencies, decisions, and failure modes

No new dependency, schema change, or calculation change is needed. Laravel's API route prefix supplies `/api`; the route declaration uses the path relative to that prefix. A request to the retired URL must have no redirect or alias and return HTTP 404. Check that behavior while the application is healthy so database unavailability cannot obscure the route result.

The new route must retain the safe JSON HTTP 503 response after failed database recovery, without partial data. The route migration does not change the worker database lifecycle required by ADR 001.

## Verification and review

Run the integration suite, Pint, and PHPStan through the configured Compose commands. Check live HTTP behavior for the new interval route, the retired route, and `/api/movies`. Inspect the resulting diff against SPEC AC01–AC05, the project PHP readability guidelines, and the review contract. Record observed results and limits for the independent reviewer; do not claim an unrun check passed.
