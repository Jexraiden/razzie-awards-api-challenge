# Razzie Awards API Challenge

This service imports a movie CSV into SQLite in memory when its PHP workers start, then reports the shortest and longest gaps between consecutive Worst Picture wins by the same producer. It implements the award interval response required by the [challenge](docs/requirements/challenge.md).

## Run locally

Docker Compose V2 is required. The stack uses PHP 8.4, Laravel 13, Octane, FrankenPHP, and SQLite in memory without the need for an external database. The supplied input is `data/raw/Movielist.csv`.

```sh
docker compose build
docker compose up -d --wait --wait-timeout 120
docker compose port app 8080
```

Compose prints a loopback host and an assigned port. Use them in the requests below. To use another CSV, place it in `data/raw/`, then recreate the container with the new path:

```sh
MOVIES_CSV=/data/name.csv docker compose up -d --force-recreate --wait --wait-timeout 120
```

Changing `MOVIES_CSV` requires container recreation because each worker imports its CSV at startup. The CSV header is `year;title;studios;producers;winner`. Inspect startup failures with `docker compose logs --tail=100 app`.

Run the integration suite and stop the service with:

```sh
docker compose run --rm --no-deps app php artisan test --no-ansi
docker compose down
```

## Use the API

Replace `PORT` with the host port printed by Compose:

```sh
curl http://127.0.0.1:PORT/api/producer-award-intervals
curl http://127.0.0.1:PORT/ready
```

`GET /api/producer-award-intervals` returns `min` and `max` arrays for the globally shortest and longest intervals. Every tie is included. Each entry names the `producer`, gives the `interval` in years, and identifies its `previousWin` and `followingWin` years. Entries are ordered by producer name and winning years. For the supplied CSV, the response is:

```json
{
  "min": [{"producer": "Joel Silver", "interval": 1, "previousWin": 1990, "followingWin": 1991}],
  "max": [{"producer": "Matthew Vaughn", "interval": 13, "previousWin": 2002, "followingWin": 2015}]
}
```

`GET /ready` returns `{"status":"ready"}` when the imported database is readable. If the database cannot be recovered, requests return HTTP 503 with `{"error":"Service unavailable"}`.

## How the work was conducted

Development followed specifications and small implementation slices, with AI agents assisting and a human supervising architecture decisions and reviews. The [system design](docs/system-design-challenge.md), [technical requirements](docs/trd.md), [product requirements](docs/prds/README.md), [slice plans and tasks](.sdd/README.md), [architecture decision](docs/adr/001-octane-sqlite-in-memory.md), and [agent workflow record](docs/engineering/agent-workflow.md) retain the details and evidence.

The [runtime spike](docs/spikes/001-sqlite-in-memory.md) tested whether worker-local SQLite data survived normal Octane worker startup and recycling and whether a lost connection could be rebuilt safely. The [pull request CI](.github/workflows/pr-ci.yml) checks documentation changes separately from code changes; code PRs run Compose build, integration tests, Pint, PHPStan, and live HTTP checks. See the [CI verification record](docs/engineering/pull-request-ci-verification.md).

## Timeline

| Date              | Main activity                                                                                  | Evidence                                                                                                                                                                                      |
| ----------------- | ---------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| December 18, 2026 | Established the challenge requirements and planned the SQLite runtime spike.                   | [Requirements](docs/requirements/challenge.md), [spike plan](docs/spikes/001-sqlite-in-memory.md)                                                                                             |
| December 19, 2026 | Validated the runtime architecture and delivered the runnable application and PR quality gate. | [ADR](docs/adr/001-octane-sqlite-in-memory.md), [implementation report](docs/engineering/runnable-local-application-report.md), [CI record](docs/engineering/pull-request-ci-verification.md) |
| December 20, 2026 | Completed the award interval endpoint and retired the movie listing route.                     | [Endpoint report](docs/engineering/producer-award-intervals-implementation.md), [retirement plan](.sdd/retire-movie-listing-route/PLAN.md)                                                    |
| December 21, 2026 | Reviewed and reorganized the project documentation, including this README.                     | [README](README.md), [system design](docs/system-design-challenge.md), [technical requirements](docs/trd.md)                                                                                  |

## Documentation index

| Document                                                                   | What it covers                                                                                      |
| -------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------- |
| [Challenge requirements](docs/requirements/challenge.md)                   | The challenge statement, constraints, and required response format.                                 |
| [Project context](docs/project-context.md)                                 | The project goals, scope, and background.                                                           |
| [System design](docs/system-design-challenge.md)                           | The delivered architecture and [proposed production deployment](docs/system-design-challenge.md#proposed-production-deployment), including a path for addressing latency if needed. |
| [Technical requirements (TRD)](docs/trd.md)                                | Implementation requirements and technical acceptance criteria.                                      |
| [Product requirements (PRDs)](docs/prds/README.md)                         | Requirements for later API changes, including route simplification and movie listing retirement.    |
| [Specifications and tasks](.sdd/README.md)                                 | Slice-level specifications, implementation plans, and task lists.                                   |
| [SQLite runtime spike](docs/spikes/001-sqlite-in-memory.md)                | Experiments that tested the in-memory database across Octane worker events and connection recovery. |
| [Architecture decision (ADR 001)](docs/adr/001-octane-sqlite-in-memory.md) | The accepted SQLite and Octane approach and its tradeoffs.                                          |
| [Agent workflow](docs/engineering/agent-workflow.md)                       | How AI assistance and human review were recorded.                                                   |
| [Engineering records](docs/engineering/README.md)                          | Delivery evidence, reviews, guidelines, and quality gate results.                                   |
| [Pull request CI workflow](.github/workflows/pr-ci.yml)                    | Automated checks for documentation and code pull requests.                                          |
