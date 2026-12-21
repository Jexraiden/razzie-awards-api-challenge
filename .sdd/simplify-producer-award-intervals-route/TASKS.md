# Simplify producer award intervals route — TASKS

**Status:** Approved by the project owner.

**Sources:** [SPEC](SPEC.md) and [PLAN](PLAN.md).

| Task | Prerequisite | Intended change and completion evidence | Applicable checks | Traceability |
| --- | --- | --- | --- | --- |
| T1 — Migrate the route | Approved SPEC and PLAN | Register `GET /api/producer-award-intervals` for the current controller and remove the old route; inspect a route-only diff. | Inspect the registered routes. | SPEC AC01–AC02; PLAN approach |
| T2 — Update integration tests | T1 | Point interval and invalid-CSV scenarios to the new route, preserve their existing assertions, and add an HTTP 404 assertion for the retired route. | Run the integration suite. | SPEC AC01–AC03, AC05; PLAN affected interfaces and failure modes |
| T3 — Update public usage and CI | T2 | Put the interval query first in the README, identify `/api/movies` as auxiliary, and update CI live HTTP checks for the new route and the retired route's 404. | Review usage instructions and CI HTTP commands. | SPEC AC02–AC04; PLAN affected interfaces |
| T4 — Verify and hand off for review | T1–T3 | Record observed outcomes and limits, inspect the final diff, and hand evidence to the independent reviewer under the local review contract. | Run the integration suite, Pint, PHPStan, and live Compose HTTP checks for both interval URLs and `/api/movies`. | SPEC AC01–AC05; PLAN verification and review |
