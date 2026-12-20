# Producer award intervals — TASKS

**Status:** Approved by the project owner.

**Sources:** [SPEC](SPEC.md) and [PLAN](PLAN.md).

| Task | Prerequisite | Intended change and completion evidence | Checks | Traceability |
| --- | --- | --- | --- | --- |
| T1 — Review partial implementation | Approved SPEC and PLAN | Align the route and calculation service with producer splitting, ordering, and exact response shape; inspect the resulting diff. | Code inspection and integration tests | AC01–AC04; PLAN approach |
| T2 — Test API calculation | T1 | Add HTTP integration tests using the supplied CSV and independent alternative datasets for ties, multiple producers, reversed rows, repeated winning years, and zero or one interval; assert explicit expected values. | Container integration suite | AC01–AC05; PLAN verification |
| T3 — Test recovery failure | T1 | Assert safe JSON HTTP 503 when database reconstruction fails for the interval route. | Container integration suite | AC06; PLAN failure behavior |
| T4 — Update CI and documentation | T2 and T3 | Check the new route through live CI HTTP; document verified behavior and commands in README and record agent interactions. | CI syntax inspection and live HTTP check | AC07; PLAN delivery |
| T5 — Reduce extrema work | T1–T4 and owner performance decision | Scan generated intervals once, retain minimum and maximum ties, sort only the response arrays, and record deferred scalability options. | Container integration suite, Pint, PHPStan | AC03–AC05; PLAN performance decision |
| T6 — Final verification and review handoff | T1–T5 | Run the container integration suite, Pint, PHPStan, and Compose HTTP checks; record results and limits, then hand the diff to independent review. | All applicable quality gates | AC01–AC07; PLAN verification and delivery |
