# Pull request CI verification record

Date: 2026-12-19. Reviewed local commit: `fc9b56f1995d1eaa4abc1d4f0ba3a3787d08ea62`.

## Local results

| Check | Observed result |
| --- | --- |
| Workflow YAML parsing | Passed with PyYAML; jobs `classify`, `application`, and `required` found. `actionlint` was unavailable, so workflow-specific syntax validation remains pending. |
| `docker compose config --quiet` and `docker compose build` | Passed. |
| `docker compose run --rm --no-deps app php artisan test --no-ansi` | Passed: 4 integration tests, 15 assertions. The expected invalid-CSV test logged an application error. |
| `docker compose run --rm --no-deps app ./vendor/bin/pint --test` | Passed: 31 files. |
| `docker compose run --rm --no-deps app ./vendor/bin/phpstan analyse --no-progress --memory-limit=1G` | Passed: no errors. |
| `docker compose up -d --wait --wait-timeout 120` | Passed: application became healthy. |
| Live `GET /ready` and `GET /api/movies` | Passed: readiness returned `{"status":"ready"}`; movies returned imported records with a `year` field. |

The Compose service was stopped after verification.

## GitHub verification status

Repository: [Jexraiden/razzie-awards-api-challenge](https://github.com/Jexraiden/razzie-awards-api-challenge). The connected account reports administrative repository permission. The GitHub integration rejected branch creation with HTTP 403, `Resource not accessible by integration`. The local Git client has no configured credentials and cannot authenticate to push. Consequently, no verification PR or GitHub Actions run was created in this session.

| Scenario | Result | Link |
| --- | --- | --- |
| Passing code PR | Pending | None |
| Documentation-only PR | Pending | None |
| Mixed PR | Pending | None |
| Deliberately failing code PR, left unmerged | Pending | None |
| `PR quality gate` required on `main` | Pending: integration has no branch protection tool, and no authenticated GitHub CLI is available | [Branch protection settings](https://github.com/Jexraiden/razzie-awards-api-challenge/settings/branches) |

After an authenticated GitHub writer is available, publish separate PRs for the four scenarios, inspect their job conclusions and run links, and require the exact check name `PR quality gate` in a `main` branch protection rule or ruleset. Verify the failed PR is blocked and leave it unmerged. Independent review of the resulting diff and run evidence remains pending.
