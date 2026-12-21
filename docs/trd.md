# TRD — Technical Requirements Document

This document describes the current technical requirements and architecture of the completed local Razzie Awards API challenge application. The [challenge requirements](requirements/challenge.md) define its required behavior; [ADR 001](adr/001-octane-sqlite-in-memory.md) records the accepted database lifecycle. A future production deployment is outside this document's scope.

## Stack

| Dimension          | Value                                                                         |
| ------------------ | ----------------------------------------------------------------------------- |
| Main language      | PHP 8.4 in the application container                                          |
| Runtime / platform | Laravel Octane with FrankenPHP, run locally through Docker Compose            |
| Main framework     | Laravel 13                                                                    |
| Database           | Embedded SQLite `:memory:`, with an independent database per serving worker   |
| Build tools        | Docker and Docker Compose for the local image and runtime                     |
| CI                 | GitHub Actions pull request workflow; `PR quality gate` is required on `main` |
| Package manager    | Composer; application dependencies are locked in `app/composer.lock`          |

The [Dockerfile](../Dockerfile), [Compose file](../compose.yaml), and [Composer manifest](../app/composer.json) define the delivered stack. The earlier [runtime spike](../experiments/sqlite-octane-frankenphp/evidence/summary.md) remains historical evidence for the lifecycle decision.

## Architecture

### Architectural pattern

The application is a small, public, read-only Laravel API with a conventional framework structure. Its required public query is `GET /api/producer-award-intervals`. `GET /ready` checks that the worker's imported database is available. The former `GET /api/movies` and `GET /api/producers/award-intervals` routes are unavailable. The retained movie listing code is not exposed as a public route.

The unchanged, versioned CSV at `data/raw/Movielist.csv` is the default input. `MOVIES_CSV` selects a different readable CSV with the same contract for local runs and integration tests. At worker startup, the application validates and imports the complete input into that worker's SQLite in-memory database. Before API and readiness requests, middleware checks for the expected schema and rebuilds from the selected CSV if the connection has lost it. A failed rebuild returns JSON HTTP 503 without partial data or internal error details. These lifecycle rules follow [ADR 001](adr/001-octane-sqlite-in-memory.md).

### Main directory structure

```text
app/          Delivered Laravel application and integration tests
data/raw/     Original challenge CSV and selectable local CSV inputs
docs/         Requirements, technical decisions, design, and evidence
experiments/  Isolated runtime spike and its evidence
```

### Main modules / layers

| Module                            | Responsibility                                                                                  |
| --------------------------------- | ----------------------------------------------------------------------------------------------- |
| HTTP/API                          | Return the interval result and readiness response; keep retired routes unavailable              |
| CSV import and database lifecycle | Validate the complete CSV, initialize each worker's database, and recover after connection loss |
| Award calculation                 | Derive consecutive distinct winning years per producer and return all shortest and longest ties |

The [challenge system design](system-design-challenge.md) records the delivered data flow, input and calculation rules, and public HTTP surface.

## Nonfunctional Requirements

| Dimension          | Requirement                                                                                                                                      |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| Performance        | No numeric response-time target is defined. The interval result must be correct for the supplied and alternative valid datasets.                 |
| Availability / SLA | No numeric availability target is defined. A failed import or database recovery must not expose partial data; recovery failure returns HTTP 503. |
| Scalability        | No numeric record-volume or concurrency target is defined. Each worker imports its own database; results must be independent of CSV row order.   |
| Security           | The API is public and read-only, without authentication or external credentials. Do not expose internal error details in API failure responses.  |
| Observability      | Log initialization and recovery failures with their underlying cause. The local container sends application logs to standard error.              |

Integration tests verify the required response against the supplied CSV and alternative datasets, including ties, duplicate winning years, row order, empty results, and failure handling. Lifecycle-sensitive changes also require real HTTP checks against the Docker Compose runtime, because framework tests alone do not exercise the serving worker lifecycle. See the [quality gates](engineering/quality-gates.md).

## External Dependencies

The running local API has no external API, database server, or other infrastructure service dependency. It requires a readable CSV input: the versioned file is mounted read-only into the Compose container by default. Docker and Docker Compose are prerequisites for local execution, not services consumed by the API.

## Conventions

### Tests

| Item             | Value                                                                                                      |
| ---------------- | ---------------------------------------------------------------------------------------------------------- |
| Framework        | PHPUnit through Laravel's test runner                                                                      |
| Full command     | `docker compose run --rm --no-deps app php artisan test --no-ansi`                                         |
| Minimum coverage | Not defined                                                                                                |
| Strategy         | Integration tests only, as required by the challenge; use live HTTP checks for lifecycle-sensitive changes |

The local formatting command is `docker compose run --rm --no-deps app ./vendor/bin/pint --test`. Static analysis uses `docker compose run --rm --no-deps app ./vendor/bin/phpstan analyse --no-progress --memory-limit=1G`. The [pull request CI workflow](../.github/workflows/pr-ci.yml) runs these checks for application changes and checks the live interval and readiness endpoints. Its [verification record](engineering/pull-request-ci-verification.md) preserves the historical CI evidence.

### Code style

- **Formatter:** Laravel Pint.
- **Static analysis:** PHPStan with Larastan at level 5.
- **Naming conventions:** Laravel and PHP conventions used by the application; no custom scheme is defined.
- **Readability:** Follow the [PHP readability guidelines](engineering/php-readability.md) for new or modified application PHP code.

### Error handling

The application rejects an invalid CSV as a whole. Startup import failures prevent a healthy service. A failed request-time rebuild returns JSON `{"error":"Service unavailable"}` with HTTP 503; the underlying exception is reported to the application log. Successful responses never use a partially imported dataset.

### Logging

- **Format:** Laravel's standard log output; no structured log contract is defined.
- **Default level:** Laravel's configured default is `debug`; the local Compose service does not override `LOG_LEVEL`.
- **Library and destination:** Laravel logging through Monolog; the local Compose service sets `LOG_CHANNEL=stderr`.

### Authentication / authorization

Not applicable to the delivered public, read-only API.

## Global Decisions (ADRs)

| #   | Title                                    | Date              | Status   | Link                                          |
| --- | ---------------------------------------- | ----------------- | -------- | --------------------------------------------- |
| 001 | Octane Worker SQLite In-Memory Lifecycle | December 18, 2026 | Accepted | [ADR 001](adr/001-octane-sqlite-in-memory.md) |
