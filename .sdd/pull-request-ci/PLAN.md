# Pull request CI — PLAN

**Status:** Approved by the project owner. **Predecessor:** [SPEC](SPEC.md).

## Approach and interfaces

Run for every pull request targeting `main`, including forks. Determine changed files across the pull request. Treat it as documentation-only only when every file is under `docs/**` or `.sdd/**`, or is `README.md`; classification errors fail the gate.

For other changes, build the existing Compose service and run the documented PHPUnit integration, Pint check, and PHPStan/Larastan level 5 commands. Start the service with a bounded wait, then require successful `/ready` and `/api/movies` responses containing imported data. Capture service logs on failure and stop Compose at job end.

Publish one stable required check result for every PR. It passes immediately for documentation-only changes and only after all application checks succeed otherwise. Configure that result in branch protection or a ruleset where permissions allow. Do not skip the workflow for documentation-only PRs, because that leaves required checks pending.

## Constraints and verification

Use GitHub hosted runners, no secrets, and read-only repository permissions. Keep local and CI Compose check commands aligned. Do not add deployment, a production image, or unit tests. Follow the accepted SQLite lifecycle ADR and the project review contract.

Validate workflow syntax locally. Exercise documentation-only, mixed, passing code, and deliberately failing code PRs; inspect jobs, required result, and merge blocking. Update README, TRD, and quality-gates documentation only with observed behavior. Submit the diff and evidence for independent review.
