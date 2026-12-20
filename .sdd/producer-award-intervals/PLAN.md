# Producer award intervals — PLAN

**Status:** Approved by the project owner.

**Sources:** [SPEC](SPEC.md), [TRD](../../docs/trd.md), [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md), [quality gates](../../docs/engineering/quality-gates.md), and [review contract](../../docs/engineering/review-contract.md).

## Approach and interfaces

Expose `GET /api/producers/award-intervals` as a public read-only JSON route. Keep the route responsible for response delivery and a dedicated application service responsible for interval calculation. Read winning films from the already imported in-memory database; no new schema or dependency is needed. Reuse the documented producer separator convention. Deduplicate years per producer, compare adjacent years, and select every global minimum and maximum tie. Sort each response array by exact producer name, then `previousWin`, then `followingWin`, independent of CSV order.

## Data and failure behavior

The response has exactly `min` and `max`; each entry has exactly `producer`, `interval`, `previousWin`, and `followingWin`. Return empty arrays when no producer has two distinct winning years and include a sole interval in both arrays. The existing database middleware verifies or rebuilds the worker's database before the route runs. Failed recovery returns safe JSON HTTP 503 and logs the underlying error, as required by ADR 001. Preserve the source CSV and existing movie endpoint.

## Verification and delivery

Add HTTP integration tests against the supplied CSV and independent alternative datasets for ties, producer splitting, duplicate winning years, reversed rows, empty intervals, one interval, response shape, and recovery failure. Extend the existing CI real HTTP step to assert the new route's response shape; integration tests assert calculated values. Run the integration suite, Pint check, PHPStan, and live Compose HTTP checks. Record observed outcomes, update the README and agent interaction record, then submit the current diff for independent review under the review contract.

The host PHP lacks the SQLite PDO driver, so authoritative checks run through the Compose service. Do not infer a successful result from an unexecuted check.

## Owner-approved refinement

The owner chose to centralize the producer-separator rule used by CSV validation and award calculation so the two cannot diverge. Keep the `/api/movies` route unchanged. Within the award calculation service, separate loading winning years, deriving adjacent intervals, and selecting extrema into methods. This provides clear extraction points if complexity grows without adding speculative service layers now. The change does not alter the approved API behavior or acceptance criteria.

## Performance decision and future options

The interval calculation is not quadratic merely because it has nested loops: producer appearances are grouped, and the per-producer year sorts dominate that part of the work. The previous extrema step sorted every calculated interval and kept all of them in memory. The owner chose to scan intervals once, retain only current minimum and maximum ties, and sort those result arrays to preserve the API order. The calculation now yields intervals to the extrema step, avoiding a complete interval array. If nearly all intervals tie, the result arrays still require comparable memory and sorting work.

Two larger options remain deferred until measurements justify them:

| Option | Potential benefit | Tradeoff and trigger |
| --- | --- | --- |
| Stream database rows in a usable order | Reduce memory used by loading all winning rows | Reading rows in batches alone does not eliminate per-producer year storage. A reliable producer order or another grouping strategy is needed; consider this when measured memory use is a problem. |
| Store producers individually and calculate in SQL | Let the database group, sort, and calculate at larger volumes | Changes schema, CSV import, and queries; every in-memory worker still rebuilds its database. Consider this when measured volume and query frequency justify the extra model complexity. |

No benchmark or numeric scale target has been established. Reassess these options using representative data before changing the architecture.
