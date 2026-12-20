# Pull request CI — TASKS

**Status:** Approved by the project owner. **Sources:** [SPEC](SPEC.md), [PLAN](PLAN.md), and the [Stage 2 plan](../../docs/engineering/compose-and-ci-stage-plan.md).

Execute in order. Record changed files, commands, observed results, and unrun checks. A completed task is not review approval.

| Task | Prerequisite and intended change | Completion evidence | SPEC |
| --- | --- | --- | --- |
| T01 — Pipeline contract | Approved PLAN. Use `build-pipeline` to record the CI policy, including documentation-only handling and the required result. | Owner-validated pipeline contract. | AC01–AC05 |
| T02 — Workflow | T01. Use `pipeline-github-actions` to add change classification, the full Compose checks, and one always-reported result. | Workflow syntax validation and local command results. | AC01–AC05 |
| T03 — Repository gate | T02. Configure the result as required for `main`, or record the permission blocker and exact setting needed. | Repository setting evidence, or a clearly pending administrative action. | AC02, AC06 |
| T04 — PR verification | T02–T03. Exercise documentation-only, mixed, passing code, and deliberately failing code PRs; leave the failing PR unmerged. | Run links, job results, and evidence that the failing PR is blocked where the required setting is available. | AC01–AC06 |
| T05 — Documentation and review | T04. Update README, TRD, and quality gates from observed results; submit the diff and evidence to a separate reviewer. | Accurate instructions and a Pass or Fail review tied to the reviewed commit. | AC07 |

## Execution status

- T01: Complete. The owner-approved policy is recorded in [the pipeline contract](../../docs/pipeline.md).
- T02: Complete. The workflow passed actionlint v1.7.12, local Compose checks, and GitHub Actions validation. Commands and results are in the [verification record](../../docs/engineering/pull-request-ci-verification.md).
- T03: Complete. `PR quality gate` is required on `main`, including for administrators.
- T04: Complete. Four separate PRs exercised documentation-only, passing code, mixed, and deliberately failing code paths. The failing PR remains open and blocked. Links and job results are in the verification record.
- T05: Documentation updated from observed results. The owner waived independent review for this sole-maintainer repository; no independent Pass or Fail review occurred. This is an owner-approved exception to the original completion evidence.
