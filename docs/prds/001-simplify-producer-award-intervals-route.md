---
artifact_type: prd
prd_number: "001"
status: ready
priority: medium
created: 2026-12-20
depends_on: []
references:
  - "../requirements/challenge.md"
  - "../../.sdd/producer-award-intervals/SPEC.md"
---

# PRD 001: Simplify the producer award intervals route

## 1. Context

- **Product/area:** Public Razzie Awards API.
- **Current state:** The required producer award interval result is available at `GET /api/producers/award-intervals`.
- **Problem:** The main query has a longer path than needed for an API centered on this result. The challenge specifies the result but does not prescribe its URL.

## 2. Proposed solution

### Product vision

Make the required shortest and longest producer award intervals available through one direct, easily identified route.

### Product decisions

1. `GET /api/producer-award-intervals` is the sole public route for the interval result.
2. `GET /api/producers/award-intervals` is retired without an alias because the API has not been released.
3. The URL has no version segment at this stage.
4. `GET /api/movies` remains an auxiliary listing.

### Out of scope

- New filters or interval queries.
- Changes to interval calculation, response fields, or tie handling.
- Changes to the movie listing behavior.
- URL versioning.

## 3. Features

### US01: Read producer award interval extremes

As an API consumer, I want to request `GET /api/producer-award-intervals` so that I can obtain the required shortest and longest intervals through a clear URL.

**Rules:**

- The response preserves the approved `min` and `max` contract, including calculation rules and ties.
- The new route is the primary API query in user documentation; the movie listing is auxiliary.

**Edge cases:**

- No producer has two distinct winning years → both arrays are empty, as already specified.
- Data recovery fails → the existing safe service-unavailable response applies.
- A client requests the retired URL → it does not return the interval result.

## 4. Acceptance criteria

### 4a. Feature criteria

- [ ] **AC01 —** `GET /api/producer-award-intervals` returns the approved `min` and `max` response for the supplied CSV and alternative datasets.
  - **Business reason:** Consumers can use the primary challenge result through the new route without a behavior change.
  - **How to verify:** Request the route with the supplied and alternative datasets and compare the response with the approved interval contract.
- [ ] **AC02 —** `GET /api/producers/award-intervals` no longer returns the interval result.
  - **Business reason:** An unreleased API does not need two names for the same query.
  - **How to verify:** Request the retired route and confirm that it is unavailable.
- [ ] **AC03 —** User documentation presents the new route as the primary query and `/api/movies` as auxiliary.
  - **Business reason:** Consumers can identify the required query immediately.
  - **How to verify:** Review the public usage instructions and examples.
- [ ] **AC04 —** Failed data recovery on the new route retains the approved safe service-unavailable response.
  - **Business reason:** Consumers do not receive partial interval data.
  - **How to verify:** Exercise the existing recovery-failure scenario through the new route.

### 4b. Success metrics

Acceptance is determined by AC01–AC04; no separate usage target is defined for this unreleased API.

## 5. Risks and dependencies

| Risk | Impact | Mitigation | Status |
| --- | --- | --- | --- |
| Internal examples or checks continue calling the retired route. | Medium | Include all usage and verification references in the SDD scope. | Pending |

**Dependencies:** No other PRD is required. The existing approved interval contract supplies the behavior preserved by AC01 and AC04.

## 6. References

- [Challenge requirements](../requirements/challenge.md) — required interval result and response format.
- [Approved producer interval SPEC](../../.sdd/producer-award-intervals/SPEC.md) — existing calculation and failure behavior.
- [System design](../system-design-challenge.md) — interval rules and data lifecycle.

## 7. Decision log

- **2026-12-20:** Use `GET /api/producer-award-intervals` without a version segment. Reason: the single primary query should have a direct URL.
- **2026-12-20:** Retire the old route without an alias. Reason: the API has not been released.
- **2026-12-20:** Keep `/api/movies` as an auxiliary listing. Reason: it supports inspection of the imported data but is not the challenge's primary result.
