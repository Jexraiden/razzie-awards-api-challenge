# Razzie Awards API Challenge

This repository serves producer award intervals and auxiliary imported movie records from a worker-local SQLite database in memory. The movie listing supports explicit winner and non-winning nominee filters.

## Requirements

Docker with Compose V2 is required. The versioned source is `data/raw/Movielist.csv`; leave it unchanged. No external database is needed.

## Run

```sh
docker compose build
docker compose up -d --wait --wait-timeout 120
docker compose port app 8080
```

Use the host and port printed by the last command for the primary query `GET /api/producer-award-intervals` and readiness check `GET /ready`. The auxiliary `GET /api/movies` query lists imported films. The interval endpoint returns `min` and `max` arrays containing every producer interval tied for the global minimum or maximum. Entries contain `producer`, `interval`, `previousWin`, and `followingWin`, ordered by producer name and then winning years. Compose publishes only on loopback, with an ephemeral host port. The selected CSV defaults to `/data/Movielist.csv` inside the container. To select another file, place it in `data/raw/` and set `MOVIES_CSV=/data/name.csv` for Compose commands. Each worker imports the complete CSV at startup. The service becomes healthy after the readiness route can read the imported database.

`GET /api/movies` lists all films in CSV import order. Use `?winner=yes` for winners or `?winner=no` for nominees that did not win. Both filtered responses retain the same movie fields. An invalid filter returns JSON HTTP 422.

```sh
docker compose logs --tail=100 app
docker compose down
```

If startup fails, inspect the logs and check the configured CSV path and its header (`year;title;studios;producers;winner`). The container cannot become healthy with missing or invalid input. A container restart may assign a different ephemeral host port; run `docker compose port app 8080` again.

## Integration and quality checks

These commands were run successfully with the Compose service during the Stage 1 implementation:

```sh
docker compose run --rm --no-deps app php artisan test --no-ansi
docker compose run --rm --no-deps app ./vendor/bin/pint --test
docker compose run --rm --no-deps app ./vendor/bin/phpstan analyse --no-progress --memory-limit=1G
```

The integration suite uses the supplied CSV, alternative datasets, and invalid input. It covers interval ties, row order, duplicate winning years, and failed recovery. Tests are integration tests only. The full challenge requirements and response format are in [challenge requirements](docs/requirements/challenge.md). See the [implementation report](docs/engineering/runnable-local-application-report.md) for the earlier stage's evidence.

## Pull request CI

The [pull request workflow](.github/workflows/pr-ci.yml) targets `main`. It classifies a PR as documentation-only when every changed file is under `docs/` or `.sdd/`, or is `README.md`. Other PRs run the Compose build, integration tests, Pint, PHPStan, and live HTTP checks. GitHub Actions runs exercised the documentation-only, passing code, mixed, and deliberately failing code paths. `PR quality gate` is required by the `main` branch protection rule, including for administrators. The failing verification PR remains unmerged. The corrected workflow ran on the code PR; the other scenarios ran the workflow currently on `main`. See the [CI verification record](docs/engineering/pull-request-ci-verification.md) for links and limits.
