# Producer award intervals — SPEC

**Status:** Approved by the project owner.

**Sources:** [Challenge requirements](../../docs/requirements/challenge.md), [system design](../../docs/system-design-challenge.md), [TRD](../../docs/trd.md), and [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md).

## Goal and boundaries

Expose the shortest and longest intervals between consecutive Worst Picture winning years for each producer through `GET /api/producers/award-intervals`. This slice includes the interval response, integration verification, CI HTTP coverage, and updated run instructions. Dedicated nominee and winner endpoints are outside this slice; the existing movie listing remains available.

## Acceptance criteria

| ID | Observable result | Source |
| --- | --- | --- |
| AC01 | `GET /api/producers/award-intervals` returns JSON objects named `min` and `max`, each containing entries with exactly `producer`, `interval`, `previousWin`, and `followingWin`. | Challenge; owner-approved scope |
| AC02 | Only winning films contribute; each producer has at most one winning year per year, and intervals compare adjacent distinct winning years in chronological order. | System design |
| AC03 | All globally shortest intervals appear in `min`, and all globally longest intervals appear in `max`, in a documented order independent of CSV row order. | Challenge; system design |
| AC04 | With no qualifying intervals, both arrays are empty. With one qualifying interval, it appears in both arrays. | System design |
| AC05 | Results are correct for the supplied CSV and alternative datasets with multiple producers, ties, reversed row order, and repeated wins in a year. | Challenge; system design |
| AC06 | Failed database recovery returns a safe JSON HTTP 503 rather than partial interval results. | ADR 001; TRD |
| AC07 | Integration tests, the local README, and the CI real HTTP check cover the interval endpoint. | Challenge; owner-approved scope; quality gates |
