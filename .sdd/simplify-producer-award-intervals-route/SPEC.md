# Simplify producer award intervals route — SPEC

**Status:** Approved by the project owner.

**Sources:** [PRD 001](../../docs/prds/001-simplify-producer-award-intervals-route.md), [previous interval SPEC](../producer-award-intervals/SPEC.md), [challenge requirements](../../docs/requirements/challenge.md), and [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md).

## Goal and boundaries

Expose the required producer award interval result at `GET /api/producer-award-intervals` and retire `GET /api/producers/award-intervals`. Preserve the response contract, calculation, and `GET /api/movies`. New filters, URL versioning, and dataset changes are outside this slice.

## Acceptance criteria

| ID | Observable result | Source |
| --- | --- | --- |
| AC01 | `GET /api/producer-award-intervals` returns JSON with `min` and `max`, preserving the fields, values, ties, and order defined in the previous SPEC for the supplied CSV and alternative datasets. | PRD AC01; previous SPEC AC01–AC05 |
| AC02 | `GET /api/producers/award-intervals` returns HTTP 404, without a redirect or alias to the new route. | PRD AC02; owner-approved 404 behavior |
| AC03 | `GET /api/movies` preserves its current behavior. | PRD product decisions and out-of-scope boundary |
| AC04 | Usage instructions present the new route as the primary query and `/api/movies` as auxiliary; active examples no longer direct consumers to the retired route. | PRD AC03 |
| AC05 | Failed data recovery on the new route retains the safe JSON HTTP 503 response without partial data. | PRD AC04; ADR 001 |
