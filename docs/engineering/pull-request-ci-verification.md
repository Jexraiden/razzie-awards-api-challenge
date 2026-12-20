# Pull request CI verification record

Verification date: 2026-12-19/20. Workflow correction commit: `5c6bb42` on [PR #3](https://github.com/Jexraiden/razzie-awards-api-challenge/pull/3). The final documentation commit follows this record.

## Local results

| Check | Observed result |
| --- | --- |
| Workflow syntax | Passed with actionlint v1.7.12 and PyYAML; jobs `classify`, `application`, and `required` found. The actionlint archive checksum was `8aca8db96f1b94770f1b0d72b6dddcb1ebb8123cb3712530b08cc387b349a3d8`. |
| `docker compose config --quiet` and `docker compose build` | Passed. |
| `docker compose run --rm --no-deps app php artisan test --no-ansi` | Passed: 4 integration tests, 15 assertions. The expected invalid-CSV test logged an application error. |
| `docker compose run --rm --no-deps app ./vendor/bin/pint --test` | Passed: 31 files. |
| `docker compose run --rm --no-deps app ./vendor/bin/phpstan analyse --no-progress --memory-limit=1G` | Passed: no errors. |
| `docker compose up -d --wait --wait-timeout 120` | Passed: application became healthy. |
| Live `GET /ready` and `GET /api/movies` | Passed: readiness returned `{"status":"ready"}`; movies returned imported records with a `year` field. |

The Compose service was stopped after verification. A local Git regression scenario confirmed that the three-dot diff excludes an application file added to `main` after a documentation PR branched. The updated JSON checks passed against the live Compose endpoints.

## GitHub verification status

Repository: [Jexraiden/razzie-awards-api-challenge](https://github.com/Jexraiden/razzie-awards-api-challenge). The `main` branch protection API reports `PR quality gate` in `required_status_checks.contexts` and `enforce_admins: true`. There were no existing branch protection settings or rulesets before this rule was created.

| Scenario | Result | Link |
| --- | --- | --- |
| Passing code PR | `classify`, `application`, and `PR quality gate` passed. The application job passed Build, Integration tests, Formatting, Static analysis, and Start and check HTTP. Later documentation commits also passed all jobs. | [PR #3](https://github.com/Jexraiden/razzie-awards-api-challenge/pull/3), [workflow correction run 50562979496](https://github.com/Jexraiden/razzie-awards-api-challenge/actions/runs/50562979496), [documentation run 50563594092](https://github.com/Jexraiden/razzie-awards-api-challenge/actions/runs/50563594092), [documentation run 50563834638](https://github.com/Jexraiden/razzie-awards-api-challenge/actions/runs/50563834638) |
| Documentation-only PR | `classify` and `PR quality gate` passed; `application` was skipped. | [PR #2](https://github.com/Jexraiden/razzie-awards-api-challenge/pull/2), [run 50562875102](https://github.com/Jexraiden/razzie-awards-api-challenge/actions/runs/50562875102) |
| Mixed PR | `classify`, `application`, and `PR quality gate` passed, including all mandatory application steps. | [PR #4](https://github.com/Jexraiden/razzie-awards-api-challenge/pull/4), [run 50563170999](https://github.com/Jexraiden/razzie-awards-api-challenge/actions/runs/50563170999) |
| Deliberately failing code PR | The added integration test failed as intended: 1 failed and 4 passed. `application` and `PR quality gate` failed; the PR API reported `mergeable_state: blocked`, `state: open`, and `merged: false`. Formatting, static analysis, and HTTP steps were skipped after the test failure. | [PR #5](https://github.com/Jexraiden/razzie-awards-api-challenge/pull/5), [run 50563235023](https://github.com/Jexraiden/razzie-awards-api-challenge/actions/runs/50563235023) |
| `PR quality gate` required on `main` | Confirmed by branch protection API, with administrator enforcement enabled. | [Branch protection settings](https://github.com/Jexraiden/razzie-awards-api-challenge/settings/branches) |

All four verification PRs remain unmerged. PR #3 ran the corrected workflow from its branch. PRs #2, #4, and #5 ran the existing workflow from `main`, which predates the merge-base and JSON-validation corrections; the corrected workflow cannot serve as the base workflow for `main` PRs until it is merged. The GitHub Actions runs annotated the pinned `actions/checkout` v4 action as targeting deprecated Node.js 20 and being forced to run on Node.js 24; the runs completed with the results above. The warning warrants a separate action-version update. Fork-origin PRs and cancellation of superseded runs were not exercised. The owner waived independent review for this sole-maintainer repository, explaining that the project goal is to demonstrate direction of an agent configuring pipelines; no independent Pass or Fail review occurred.
