---
artifact_type: prd
prd_number: "002"
status: draft
priority: medium
created: 2026-12-20
depends_on: []
references:
  - "../requirements/challenge.md"
  - "001-simplify-producer-award-intervals-route.md"
---

# PRD 002: Retire the movie listing route

## 1. Context

- **Product/area:** Public Razzie Awards API.
- **Current state:** `GET /api/movies` exposes an auxiliary listing of imported films and supports a `winner` filter.
- **Problem:** The listing helped validate data during development, but is no longer needed as a public route for the challenge.

## 2. Proposed solution

### Product vision

Expose only the API query needed for the challenge while retaining the movie listing code for possible future reactivation.

### Product decisions

1. Requests to `GET /api/movies`, with or without a `winner` filter, return HTTP 404.
2. The movie listing route has no redirect or replacement.
3. Public usage instructions no longer present the listing as available.
4. The listing implementation remains in the repository for possible reactivation.
5. This PRD supersedes PRD 001's decision to keep `/api/movies` as an auxiliary listing.

### Out of scope

- Changes to the producer award intervals response or its route.
- Deleting or redesigning the movie listing implementation.
- Adding another public movie listing endpoint.

## 3. Features

### US01: Retire the public movie listing

As an API consumer, I want the published routes to reflect the challenge's intended API so that I do not rely on an auxiliary development endpoint.

**Rules:**

- `GET /api/movies` is unavailable to API consumers.
- Requests with `winner` filters are also unavailable.
- Public instructions describe the producer award intervals query without advertising a movie listing.

**Edge cases:**

- A client requests `/api/movies?winner=yes` or `/api/movies?winner=no` → the response is HTTP 404.
- A client requests the required producer award intervals route → its existing behavior remains available.

## 4. Acceptance criteria

- [ ] **AC01 —** `GET /api/movies`, including requests with `winner` filters, returns HTTP 404.
  - **Business reason:** Consumers cannot access the retired route.
  - **How to verify:** Send unfiltered and filtered requests in an integration test.
- [ ] **AC02 —** Current public usage instructions do not present `/api/movies` as an available route.
  - **Business reason:** Documentation matches the public API.
  - **How to verify:** Review the README.
- [ ] **AC03 —** `GET /api/producer-award-intervals` retains its approved response.
  - **Business reason:** Retiring the auxiliary route must preserve the challenge result.
  - **How to verify:** Run its integration tests and the live HTTP check.

### Success metrics

Acceptance is determined by AC01–AC03; no separate usage target is defined.

## 5. Risks and dependencies

| Risk | Impact | Mitigation | Status |
| --- | --- | --- | --- |
| Existing checks expect the retired route to return movie data. | Medium | Replace those expectations with a 404 integration check and remove the movie listing calls from the CI live HTTP step. | Pending |

**Dependencies:** No other PRD is required. PRD 001 documents the earlier route decision that this PRD supersedes.

## 6. References

- [Challenge requirements](../requirements/challenge.md) — required API result.
- [PRD 001](001-simplify-producer-award-intervals-route.md) — earlier decision to retain the auxiliary listing.

## 7. Decision log

- **2026-12-20:** Retire `/api/movies` with HTTP 404 and no replacement. Reason: the listing served development validation and is no longer needed publicly.
- **2026-12-20:** Keep the listing implementation for possible future reactivation. Reason: it may be useful again.
- **2026-12-20:** Keep an integration test for HTTP 404 and remove the movie listing calls from CI's live HTTP step. Reason: verify public inaccessibility without continuing to test the retired listing behavior.
