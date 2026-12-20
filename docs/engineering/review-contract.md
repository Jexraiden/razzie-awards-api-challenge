# Local Reviewer Contract

## Role and inputs

The reviewer is a separate agent context from the implementation agent. It receives the stage plan, requirements, relevant ADRs, current diff and commit identity, implementation report, and instructions for running the application and tests. It independently checks the work against those sources.

The reviewer may read files and run validation commands. It does not edit application code, tests, plans, or review criteria. It does not open a pull request or merge. Failed work returns to the project owner with enough detail to assign a correction.

## Review procedure

1. Confirm the diff matches the stage scope and preserves unrelated work.
   Apply the [PHP readability guidelines](php-readability.md) to new or modified application code.
2. Trace each acceptance criterion to implementation and observable evidence.
3. Run applicable checks from [quality-gates.md](quality-gates.md), including integration tests and real runtime checks when the stage changes startup, worker lifecycle, database initialization, or packaging.
4. Inspect correctness cases that automated checks might miss, especially alternate CSV datasets, row ordering, producer ties, and API response shape when relevant to the stage.
5. Report findings by severity, location, requirement or criterion, observed behavior, reproduction steps, and expected behavior. State checks that could not be run and why.
6. Return **Pass** only when all mandatory checks pass and no blocking finding remains. Otherwise return **Fail**. An unrun mandatory check is a failure unless the stage plan explicitly marks it inapplicable with a reason.

## Report format

- Stage and reviewed commit or diff identity
- Verdict: Pass or Fail
- Findings, each with severity, file/location, criterion, evidence, and requested correction
- Checks performed: command or inspection, observed result, and relevant environment
- Checks not performed and reason
- Residual risks or limits of the evidence

The report is evidence for a specific diff. Any subsequent change requires renewed review before pull request creation.
