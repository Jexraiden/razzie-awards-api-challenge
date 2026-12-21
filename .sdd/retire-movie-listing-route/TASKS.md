# Retire the movie listing route — TASKS

**Status:** Approved by the project owner.

**Sources:** [SPEC](SPEC.md), [PLAN](PLAN.md), and [PRD 002](../../docs/prds/002-retire-movie-listing-route.md).

| Task | Prerequisite | Intended change | Completion evidence and checks | Traceability |
| --- | --- | --- | --- | --- |
| T1 — Retire route registration | Approved SPEC and PLAN | Comment out the `/movies` route registration with a short English explanation. Keep the movie listing implementation. | Route inspection shows no active movie registration; requests to the unfiltered and filtered URLs return 404 in integration tests. | SPEC AC01, AC02, AC05; PLAN approach |
| T2 — Update integration coverage | T1 | Replace expectations of movie listing responses with HTTP 404 assertions. Keep applicable readiness and recovery scenarios on available routes. | Full integration suite passes for the supplied CSV and alternative datasets, including the producer interval contract. | SPEC AC01, AC02, AC04, AC06; PLAN approach and failure modes |
| T3 — Update CI and public instructions | T1 | Remove the three movie listing calls from CI's live HTTP step and remove listing instructions from the README. | CI workflow inspection shows no live movie requests; README describes the available routes accurately. | SPEC AC03, AC06; PLAN affected interfaces |
| T4 — Verify and hand off | T1–T3 | Run the configured integration, Pint, and PHPStan checks; inspect the final diff and collect observed outcomes for an independent reviewer. | Record command results and any limits. Reviewer checks the diff against SPEC AC01–AC06 and the local review contract. | All SPEC criteria; PLAN verification and review |
