# TRD — Technical Requirements Document

This document records the global technical direction for the production Razzie Awards API. The [challenge requirements](requirements/challenge.md) define required behavior; the [accepted ADR](adr/001-octane-sqlite-in-memory.md) defines the in-memory database lifecycle. The isolated spike demonstrates that lifecycle in its tested environment, but does not validate the final API's award calculations.

## Stack

| Dimension | Value |
| --- | --- |
| Main language | PHP 8.4, following the tested spike runtime |
| Runtime / platform | Laravel Octane with FrankenPHP, run locally through Docker Compose |
| Main framework | Laravel 13, following the tested spike framework line |
| Database | Embedded SQLite, strictly in memory |
| Build tools | Docker Compose for local execution; a production image is not yet defined |
| CI | Corrected GitHub Actions workflow passed a code PR; the workflow on `main` handled documentation-only, mixed, and deliberately failing code PRs; `PR quality gate` is required on `main` |
| Package manager | Composer; application dependency versions are locked in `app/composer.lock` |

The spike's observed versions and commands are recorded in its [evidence summary](../experiments/sqlite-octane-frankenphp/evidence/summary.md). Its application and lockfile are experimental inputs, not the production application.

## Architecture

### Architectural pattern

A small, read-only Laravel REST API with conventional framework structure. The production application lives in `app/`. No external database service is required. Each serving worker owns an independent SQLite in-memory database. The worker initializes schema and CSV data during startup; before dynamic request handling, it verifies that the current connection has the schema and rebuilds from the configured CSV if needed. Failed reconstruction returns HTTP 503 without serving partial data. These lifecycle rules come from [ADR 001](adr/001-octane-sqlite-in-memory.md).

The original CSV in `data/raw/Movielist.csv` remains unchanged. The application imports from a configured CSV path so integration tests can use alternative datasets. A production release must make the selected CSV readable to every worker. Experimental diagnostic routes and worker identifiers must not be exposed by the production API.

### Main directory structure

```text
app/          Production Laravel application and its integration tests
data/raw/     Authoritative, unchanged challenge CSV
docs/         Requirements, decisions, engineering process, and evidence
experiments/  Isolated runtime spike; not production code
```

### Main modules / layers

| Module | Responsibility |
| --- | --- |
| HTTP/API | Expose read-only resources and the required producer-interval response |
| CSV import and database lifecycle | Initialize each worker's in-memory database and recover after connection loss |
| Award query logic | Derive consecutive producer wins and all shortest/longest ties from the imported dataset |

This table describes responsibilities, not a required class or directory layout within Laravel.

The [challenge system design](system-design-challenge.md) defines the import contract, producer identity, interval calculation, and local verification boundaries. It does not define a scaled production deployment.

## Nonfunctional Requirements

| Dimension | Requirement |
| --- | --- |
| Performance | No numeric response-time target defined. Correctness remains mandatory for the supplied and alternative datasets. |
| Availability / SLA | No numeric availability target defined. A worker must not serve partial data; failed database reconstruction returns HTTP 503. |
| Scalability | No numeric record-volume or concurrency target defined. Results must be correct for other datasets regardless of CSV row order. |
| Security | Public, read-only API without authentication. No personal data or external credentials are part of the intended API. Do not expose internal error details in responses. |
| Observability | Record the cause of initialization and recovery failures in application logs. The exact log format is deferred to implementation. |

Integration tests must verify the challenge response with the supplied CSV and meaningful alternative datasets. Changes to worker startup, connection recovery, or local packaging also require real HTTP checks against the Docker Compose runtime; framework tests alone do not exercise the serving worker lifecycle. See the [quality gates](engineering/quality-gates.md).

## External Dependencies

No external API or infrastructure service is required to serve requests. The versioned CSV is a required local input, and Docker Compose is the selected local execution method; neither is an external service dependency. A production image and deployment destination are not yet defined.

## Conventions

### Tests

| Item | Value |
| --- | --- |
| Framework | PHPUnit through Laravel's test runner |
| Full command | `php artisan test` from the production `app/` directory, or the equivalent command inside its local container |
| Minimum coverage | Not defined |
| Strategy | Integration tests only; exercise HTTP behavior and imported data. Use real HTTP runtime checks for lifecycle-sensitive changes. |

The local container integration command is `docker compose run --rm --no-deps app php artisan test --no-ansi`. Formatting uses `docker compose run --rm --no-deps app ./vendor/bin/pint --test`; static analysis uses `docker compose run --rm --no-deps app ./vendor/bin/phpstan analyse --no-progress --memory-limit=1G`. These commands use the Stage 1 Compose service and were executed for that stage. The image contains development dependencies because the same service is used for local and later CI checks; it is not a production deployment image.
The [Compose and CI stage plan](engineering/compose-and-ci-stage-plan.md) defines the implementation order. The [CI verification record](engineering/pull-request-ci-verification.md) separates local results from pending GitHub Actions evidence.

### Code style

- **Formatter:** Laravel Pint.
- **Static analysis:** PHPStan with Larastan, initially at level 5. Raise the level only after reviewing its results.
- **Naming conventions:** Follow the Laravel and PHP conventions established by the production scaffold; no custom naming scheme is defined.
- **Readability:** Follow the [PHP readability guidelines](engineering/php-readability.md) for new or modified application code.

### Error handling

Return JSON errors without internal implementation details. Log the underlying cause. If the in-memory database cannot be initialized or recovered, return HTTP 503 rather than a successful response with partial data, as required by ADR 001.

### Logging

- **Format:** Not defined; choose during implementation.
- **Default level:** Not defined; choose during implementation.
- **Library:** Laravel's application logging facilities; no separate logging service selected.

### Authentication / authorization

Not applicable. The API is public and read-only.

## Global Decisions (ADRs)

| # | Title | Date | Status | Link |
| --- | --- | --- | --- | --- |
| 001 | Octane Worker SQLite In-Memory Lifecycle | December 18, 2026 | Accepted | [ADR 001](adr/001-octane-sqlite-in-memory.md) |

The ADR is stored in the repository's existing `docs/adr/` directory. This TRD indexes that path directly.
