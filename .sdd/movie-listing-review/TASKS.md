# Movie listing review — TASKS

**Status:** Approved by the project owner. **Sources:** [SPEC](SPEC.md) and [PLAN](PLAN.md).

| Task | Prerequisite | Change and completion evidence | Checks and trace |
| --- | --- | --- | --- |
| T1 Record stage | Owner approval | Save consistent SPEC, PLAN, TASKS | Inspect sources; AC01–AC06 |
| T2 Refactor listing | T1 | Controller serves preserved list and validated filters | HTTP tests; AC01–AC04 |
| T3 Cover edge cases | T2 | Tests assert supplied and alternative data, fields, order, empty and invalid filters, recovery, and interval regression | Container suite; AC01–AC06 |
| T4 Update delivery | T3 | CI HTTP checks both filters; README and interaction record updated | Workflow inspection; AC05–AC06 |
| T5 Verify and review | T1–T4 | Record Compose build, tests, Pint, PHPStan, real HTTP, and limits; submit diff for independent review | Quality gates; AC01–AC06 |
