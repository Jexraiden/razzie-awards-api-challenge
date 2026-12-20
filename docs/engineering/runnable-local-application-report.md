# Runnable local application — implementation report

**Date:** December 19, 2026. **Scope:** T01–T06 of `.sdd/runnable-local-application/TASKS.md`. The working tree diff is the review identity; no implementation commit or PR was created. The pre-existing untracked `.sdd/` directory was preserved.

## T01 — Scaffold

- **Files:** `app/` Laravel scaffold, `app/composer.json`, `app/composer.lock`, `app/phpstan.neon`; removed scaffold example tests.
- **Commands and results:** `composer create-project laravel/laravel app '^13.0' --no-interaction` exited 0; `composer require laravel/octane:^2.0` and `composer require --dev larastan/larastan:^3.0` exited 0; `php artisan --version` reported Laravel 13.48.0. Lockfile versions: Octane 2.28.0, Pint 1.33.0, PHPUnit 12.5.50, Larastan 3.16.0, PHPStan 2.4.0. Host PHP: 8.4.28.
- **Limit:** The scaffold's automatic migration warned that the host PHP lacks the SQLite driver. The application uses SQLite inside the Docker image. No experiment route or diagnostic class was copied.

## T02 — Import and lifecycle

- **Files:** `app/app/Support/MovieDatabase.php`, `app/app/Providers/MovieDatabaseServiceProvider.php`, `app/app/Http/Middleware/EnsureMovieDatabase.php`, `app/config/movies.php`, `app/bootstrap/providers.php`, `app/bootstrap/app.php`, `app/tests/Integration/MovieDatabaseTest.php`, `app/tests/Fixtures/*.csv`.
- **Commands and results:** `docker compose -p razzie-stage1-qa run --rm --no-deps app php artisan test --no-ansi` exited 0 after the final build: 4 tests, 15 assertions. The supplied CSV imported 206 rows; the alternative fixture imported 2. Invalid rows raised an exception; the failed-recovery HTTP test returned safe 503 and emitted an error log. The test closes the SQLite connection and confirms reimport of the supplied CSV.
- **Limit:** The permanent HTTP failed-recovery test uses Laravel's framework request path. A separate temporary mount was used for the live worker check described under T05; no diagnostic endpoint was added to the production API. Startup failure logs were added after the first invalid-startup exercise and were not separately verified in that scenario.

## T03 — HTTP resources

- **Files:** `app/routes/api.php`, `app/routes/web.php`, `app/tests/Integration/MovieHttpTest.php`.
- **Commands and results:** The integration suite passed the alternative dataset, repeated request equality, readiness 200, and safe 503 checks. Host `GET /api/movies` returned HTTP 200, 29,732 bytes, and 206 records from the supplied CSV. Two requests and a request after container restart had the same SHA-256: `da90290671b9fe6cd2f5f36e4b2fcbfaba2853f114b811ac0777c826ca1b7179`.
- **Limit:** No pagination or award-interval endpoint is included in this stage.

## T04 — Local container

- **Files:** `Dockerfile`, `.dockerignore`, `.hadolint.yaml`, `compose.yaml`.
- **Commands and results:** `docker compose config --quiet` exited 0. Hadolint v2.14.0 with `.hadolint.yaml` exited 0. First image build exited 1 because Composer lacked ZIP support; adding `zip` resolved it. The final `docker compose -p razzie-stage1-qa build --quiet` exited 0. `up -d --force-recreate --wait --wait-timeout 120` exited 0 with app healthy. Image inspection: `USER=www-data`, exec-form command, local HTTP healthcheck, image size 833,979,313 bytes at inspection. The base is `dunglas/frankenphp:php8.4`; the Composer binary comes from `composer:2.9`. One service, no external database, loopback ephemeral host port, CSV bind mounted read-only.
- **Limit:** Image history was not independently scanned for secrets. No production deployment image or vulnerability scan is claimed.

## T05 — Runtime verification

- **Files:** No new files; the test fixtures and container definitions above supplied controls.
- **Commands and results:** Host `curl` to `/api/movies` returned 200 and 29,732 bytes. `docker compose -p razzie-stage1-qa restart app` exited 0; the host port changed from 32769 to 32770. The first request to the old port failed with connection refused; a request to the new port returned 200 and the same response hash. `MOVIES_CSV=/data/missing.csv docker compose -p razzie-stage1-invalid up -d --wait --wait-timeout 35` exited 1, the container exited 1, and logs reported that its worker did not reach `frankenphp_handle_request()`. No healthy partial service was observed. The current service inspection reported `RestartCount=0`, `running`, `healthy`.
- **Additional live worker check:** A separate `razzie-stage1-recovery` Compose project mounted `/tmp/razzie-recovery-fixture/api.php` over `/app/routes/api.php` read-only and a temporary CSV directory at `/fixtures`. The mounted route added `POST /api/__close-connection` calling `DB::connection('sqlite')->disconnect()`, only in this isolated test container. The selected CSV was `/fixtures/recovery.csv`, a copy of the 2-row alternative fixture. `up -d --wait --wait-timeout 120` exited 0 and `GET /api/movies` returned 200 with both rows. `POST /api/__close-connection` returned 200, and the next `GET /api/movies` returned 200 with both rows. After a second close, moving the temporary CSV to `recovery.csv.held` made the next `GET /api/movies` return JSON 503 `{"error":"Service unavailable"}` without internal details. Compose logs contained `local.ERROR: Movie CSV is missing or unreadable`. Restoring the CSV made the next `GET /api/movies` return 200 with both rows. The first attempt used `DB::disconnect('sqlite')`; it returned 200 even after removing the CSV and therefore did not prove loss of the persistent worker connection. The test was repeated with the connection object's `disconnect()` method, which produced the observed 503.
- **Limit:** The mounted diagnostic route and CSV exist only under `/tmp`, outside the production API and the repository. The first invalid-startup logs did not display the application-level CSV cause.

## T06 — Quality and instructions

- **Files:** `README.md`, `docs/trd.md`, this report.
- **Commands and results:** After the final build, integration tests exited 0 (4 passed, 15 assertions); `./vendor/bin/pint --test` exited 0 (31 files); `./vendor/bin/phpstan analyse --no-progress --memory-limit=1G` exited 0 (no errors, level 5). PHPStan without the explicit memory limit failed due to the image's default 128 MB PHP limit. README commands use the same Compose service and correspond to executed forms with the isolated `-p` option.
- **Limit:** The exact generic README commands were not separately run without the isolated project name. CI is outside this stage.

## Docker validation gate

| Level | Result | Evidence |
| --- | --- | --- |
| 1 Lint | Pass | Hadolint v2.14.0 exit 0, no findings. |
| 2 Build | Pass | Final Compose build exit 0 after adding ZIP. |
| 3 Inspection | Partial | `USER=www-data`, exec command, healthcheck, version-tagged bases, image 833,979,313 bytes; history secret scan not run. |
| 4 Start | Pass | Compose `up --wait` exit 0, healthy. |
| 5 Stability | Pass | `RestartCount=0`, `running`, `healthy` on final inspection. |
| 6 Answer | Pass | Host `GET /api/movies` returned 200 and 29,732 bytes. |
| Teardown | Pass | `docker compose -p razzie-stage1-qa down -v --remove-orphans`, and corresponding commands for `razzie-stage1-invalid` and `razzie-stage1-review`, exited 0. No persistent volume is defined. |

## Requirement trace

AC01: Compose build and healthy startup. AC02: worker startup import, supplied and alternative fixture tests. AC03: host HTTP 200 and repeated equal hashes. AC04: readiness and failed invalid startup. AC05: container restart and equal response hash. AC06: framework integration recovery plus live worker HTTP recovery, safe 503, and cause log using an isolated mounted fixture. AC07: integration suite only. AC08: README, TRD, and this evidence report.

## T07 — Independent review handoff and result

The separate reviewer received the uncommitted working tree diff before the live worker check above, this implementation report, the SPEC, PLAN, task list, stage plan, requirements, TRD, ADR 001, system design, quality gates, and review contract. The reviewer made no code edits, PR, or merge. **Initial verdict: Fail.** The finding and subsequent independent re-review are recorded below.

| Severity | Location and criterion | Independent evidence | Requested correction |
| --- | --- | --- | --- |
| Blocking | T05 runtime verification; AC06; `app/app/Support/MovieDatabase.php` and `app/app/Http/Middleware/EnsureMovieDatabase.php` lifecycle path | The reviewer found framework integration tests for connection loss and failed reconstruction, but no real HTTP exercise against an active Octane worker. The implementation report explicitly lists this as unreproduced. | Induce connection loss and failed rebuilding in the live worker with a controlled fixture, observe the subsequent HTTP responses and logs, then request review of the resulting diff. |

**Checks performed by reviewer:** In isolated Compose project `razzie-stage1-review`, `docker compose -p razzie-stage1-review run --rm --no-deps app php artisan test --no-ansi` exited 0 with 4 tests and 15 assertions; `docker compose -p razzie-stage1-review run --rm --no-deps app ./vendor/bin/pint --test` exited 0 with 31 files; `docker compose -p razzie-stage1-review run --rm --no-deps app ./vendor/bin/phpstan analyse --no-progress --memory-limit=1G` exited 0 with no errors at level 5.

**Checks not performed in the initial review:** Live Octane worker connection-loss and failed-rebuild HTTP checks; no suitable control was available at that point. The passing suite did not prove these runtime behaviors. The initial Fail remains evidence for the earlier diff and report identity.

### Independent re-review

**Identity:** Current uncommitted working tree diff after the live worker evidence above. **Verdict: Pass.** The reviewer independently used the isolated temporary fixture. `POST /api/__close-connection` returned 200; the next `GET /api/movies` returned 200 with both rows. After another close and temporary CSV removal, `GET /api/movies` returned JSON 503 with the exact public error; the cause `Movie CSV is missing or unreadable` appeared in logs. Restoring the CSV returned the two rows with HTTP 200. The temporary route is absent from the production API.

The reviewer also ran `git diff --check` (exit 0), integration tests (4 tests, 15 assertions), Pint (31 files), and PHPStan level 5 (no errors), all successfully. The live connection-loss control is a temporary mounted fixture rather than permanent regression automation. The Pass applies only to the reviewed working-tree diff; any subsequent change requires renewed review.
