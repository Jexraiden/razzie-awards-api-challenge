# Retire the movie listing route — SPEC

**Status:** Approved by the project owner.

**Sources:** [PRD 002](../../docs/prds/002-retire-movie-listing-route.md), [challenge requirements](../../docs/requirements/challenge.md), [TRD](../../docs/trd.md), and [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md).

## Goal and boundaries

Retire `GET /api/movies` from the public API. Requests to that path return HTTP 404, including requests with `winner` filters. Keep the movie listing implementation available in the repository for possible reactivation.

Preserve `GET /api/producer-award-intervals` and its approved response. Do not add a replacement movie endpoint, change the interval calculation, or alter CSV import and database recovery behavior.

## Acceptance criteria

| ID | Observable result | Source |
| --- | --- | --- |
| AC01 | `GET /api/movies` returns HTTP 404, with no redirect or replacement response. | PRD 002, product decisions 1–2; PRD AC01 |
| AC02 | `GET /api/movies?winner=yes` and `GET /api/movies?winner=no` return HTTP 404. | PRD 002, US01 edge cases; PRD AC01 |
| AC03 | Current public usage instructions do not present `/api/movies` or its filters as available. | PRD 002 AC02 |
| AC04 | `GET /api/producer-award-intervals` retains its approved response for the supplied CSV and alternative datasets. | PRD 002 AC03; challenge requirements |
| AC05 | The movie listing implementation remains in the repository for possible reactivation. | PRD 002, product decision 4 |
| AC06 | CI's live HTTP step no longer requests `/api/movies`; the integration suite checks that the retired route returns 404. | PRD 002, decision log; owner's verification choice |
