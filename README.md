# Razzie Awards API Challenge

This repository contains the first runnable local application stage. It serves imported movie records from a worker-local SQLite database in memory. The award-interval endpoint, remaining resources, and CI belong to later stages.

## Requirements

Docker with Compose V2 is required. The versioned source is `data/raw/Movielist.csv`; leave it unchanged. No external database is needed.

## Run

```sh
docker compose build
docker compose up -d --wait --wait-timeout 120
docker compose port app 8080
```

Use the host and port printed by the last command for `GET /ready` and `GET /api/movies`. Compose publishes only on loopback, with an ephemeral host port. The selected CSV defaults to `/data/Movielist.csv` inside the container. To select another file, place it in `data/raw/` and set `MOVIES_CSV=/data/name.csv` for Compose commands. Each worker imports the complete CSV at startup. The service becomes healthy after the readiness route can read the imported database.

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

The integration suite uses the supplied CSV, an alternative fixture, and invalid input. Tests are integration tests only. The full challenge requirements and response format are in [challenge requirements](docs/requirements/challenge.md). See the [implementation report](docs/engineering/runnable-local-application-report.md) for exact observed results and limits.
