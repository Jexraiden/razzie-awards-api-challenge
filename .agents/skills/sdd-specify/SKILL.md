---
name: sdd-specify
description: Turn an approved feature PRD or infrastructure stage plan into reviewed SPEC, PLAN, and TASKS artifacts before coding.
---

# SDD Specify

Produce one slice in `.sdd/<slug>/SPEC.md`, `PLAN.md`, and `TASKS.md`. Accept an approved PRD or infrastructure stage plan. Read its source, the TRD, relevant ADRs, repository state, and review rules. Never infer approval from a file's existence.

1. Draft SPEC with source links, goal, boundaries, observable behavior, and source-traced acceptance criteria. Exclude implementation choices. Show it and wait for explicit owner validation before saving or drafting PLAN.
2. Inspect the repository again. Draft PLAN with approach, affected interfaces, dependencies, local decisions, failure modes, ADR compliance, and verification. Resolve conflicts and missing decisions. Show it and wait for validation before saving or drafting TASKS.
3. Draft TASKS as ordered, bounded work. Each task states prerequisites, intended change, completion evidence, applicable checks, and traceability to SPEC and PLAN. Include final verification and reviewer handoff. Show it and wait for validation before saving.

Check consistency at every transition. Changes to an earlier artifact require renewed validation of affected later artifacts. When editing existing artifacts, compare with current sources and preserve valid decisions and task history. If a mandatory decision is unresolved, stop at the last validated artifact and state what unblocks progress.

Report artifact paths, source decisions, unresolved items, and the first executable task. Hand off to an implementation agent. Do not implement tasks, change application code, create a PR, or claim checks passed.
