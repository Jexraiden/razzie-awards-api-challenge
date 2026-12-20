# Movie listing review — SPEC

**Status:** Approved by the project owner.
**Sources:** [Challenge](../../docs/requirements/challenge.md), [system design](../../docs/system-design-challenge.md), [ADR 001](../../docs/adr/001-octane-sqlite-in-memory.md), and owner decisions in the planning conversation.

## Goal and boundaries

Make winner and non-winning nominee reads explicit through the existing movie listing. Preserve its unfiltered response and the award-interval endpoint. Do not add pagination, another importer, or another movie endpoint.

## Acceptance criteria

| ID | Observable result | Source |
| --- | --- | --- |
| AC01 | `GET /api/movies` without a filter preserves the current JSON array, fields, and order by imported id. | Existing contract; owner |
| AC02 | `winner=yes` returns only winning movies and `winner=no` only non-winning nominees; no matches returns `[]`. | Challenge; owner |
| AC03 | An invalid, empty, or non-scalar winner filter returns JSON HTTP 422. | Owner |
| AC04 | Results reflect the selected imported CSV; failed reconstruction returns safe JSON HTTP 503 without partial data. | System design; ADR 001 |
| AC05 | Integration tests cover supplied and alternative CSVs, filters, preserved fields and ordering, empty results, invalid input, and recovery. | Challenge; system design |
| AC06 | The existing award-interval response remains correct. | Existing endpoint contract |
