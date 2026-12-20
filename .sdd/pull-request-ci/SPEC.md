# Pull request CI — SPEC

**Status:** Approved by the project owner.

**Sources:** [Stage 2 plan](../../docs/engineering/compose-and-ci-stage-plan.md), [quality gates](../../docs/engineering/quality-gates.md), [review contract](../../docs/engineering/review-contract.md), and the owner-approved documentation-only policy.

## Goal and boundaries

Every pull request targeting `main` receives a required result. Documentation-only changes can merge without application checks; all other changes must pass application validation. This slice does not include deployment, production image publication, secrets, or unit tests.

## Acceptance criteria

| ID | Observable result |
| --- | --- |
| AC01 | A PR is documentation-only only when every changed file is under `docs/**` or `.sdd/**`, or is `README.md`. Mixed PRs receive full validation. |
| AC02 | Every PR, including one from a fork, receives a reported required result without exposing secrets. |
| AC03 | Documentation-only PRs receive a fast result without building or testing the application. |
| AC04 | Other PRs build the existing Compose service; run PHPUnit integration tests, Pint check mode, and PHPStan/Larastan level 5; and verify live readiness and imported data over HTTP. |
| AC05 | Any failed mandatory check, unexpected HTTP response, or bounded wait timeout fails the required result. Relevant service logs are available for diagnosis. |
| AC06 | A green code PR, a documentation-only PR, a mixed PR, and a separate unmerged failing code PR demonstrate the gate. The failing PR is blocked from merging when repository settings permit required checks. |
| AC07 | README, TRD, and quality-gates documentation describe only behavior verified by workflow runs. A separate reviewer assesses the CI slice. |
