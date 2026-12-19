# Razzie Awards API Challenge

> **Current implementation handoff:** [Compose and CI stages](docs/engineering/compose-and-ci-stage-plan.md). The production application and CI are not yet implemented; commands in the stage plan are acceptance targets, not verified run instructions.

This repository is the starting point for a backend technical challenge: build a RESTful API for reading Worst Picture nominees and winners from the Golden Raspberry Awards and identifying the producers with the shortest and longest intervals between consecutive wins.

The application has not been implemented yet. This README records the required behavior, the planned engineering approach, and the technical question that must be resolved before the runtime architecture is finalized. It will be updated as the project is built and verified.

## Challenge requirements

- Load the supplied movie CSV into an embedded, in-memory database when the application starts. No external database installation should be required.
- Provide a RESTful API at Richardson Maturity Model level 2 for reading the nominees and winners.
- Return every producer tied for the shortest or longest interval between consecutive wins, using the challenge's `min` and `max` response format.
- Use integration tests only. Verify that results match the supplied data and remain correct with other datasets, regardless of CSV row order.
- Document how to run the application and its integration tests once those commands are available.
- Keep a repository record of AI agent interactions. Code quality and performance remain subject to conventional review.

The full requirements and example response are in the [challenge requirements](docs/requirements/challenge.md). The original CSV in [`data/raw/`](data/raw/) is the authoritative input and must remain unmodified.

## Planned technical direction

| Area | Direction | Status |
| --- | --- | --- |
| Language and framework | PHP and Laravel | Selected |
| Application runtime | Laravel Octane | Selected for validation |
| Application server | FrankenPHP in Docker | Proposed for the validation experiment |
| Database | Embedded SQLite in memory | Required approach |
| Continuous integration | GitHub Actions | Planned |

The intended application is a small, read-only backend. A worker would initialize its database and import the CSV at startup, then serve requests using that data. The exact initialization mechanism, runtime configuration, API routes, data rules, and supporting quality tools are not finalized.

### Runtime validation before the architecture decision

SQLite's `:memory:` database exists only while its connection remains open. Octane keeps application workers alive between requests, but that alone does not prove that this application's import and request paths will use the same live database connection. A separate Artisan process also cannot initialize a worker's private in-memory database.

The research starting points are the [Laravel Octane documentation](https://laravel.com/docs/octane) and the [SQLite in-memory database documentation](https://www.sqlite.org/inmemorydb.html). They establish feasibility and the connection constraint; the experiment below must verify the actual configuration.

The proposed [Technical Spike 001](docs/spikes/001-sqlite-in-memory.md) defines the hypotheses, acceptance criteria, scenarios, and evidence to collect. Its implementation will be isolated on the `spike/sqlite-octane-frankenphp` branch in [`experiments/sqlite-octane-frankenphp/`](experiments/sqlite-octane-frankenphp/README.md), separate from the production application. It will start with a small synthetic CSV, then check the supplied CSV without changing the original. The experiment will run Octane with FrankenPHP and one worker in Docker first, using an existing compatible image where possible. It will check that:

1. The worker creates the schema and imports the CSV at startup.
2. Several real HTTP requests return consistent results without importing the CSV on every request.
3. Recycling the worker rebuilds the database and preserves the API result.
4. Restarting with a different CSV changes the result, and invalid input produces an observable startup failure.

It will also check multiple workers, concurrent requests, and database connection recreation. These are proposed scenarios; none has been executed yet.

The experiment will record the commands, versions, observations, and outcome. If the combination works simply and reproducibly, it can become the runtime architecture. If it does not, the project will reassess Octane and document the reason, alternatives, and trade-offs before implementation proceeds. **No experiment result is claimed yet.** A subsequent architectural decision record will reference the spike evidence; no ADR has been accepted.

## Engineering and verification approach

The project will use AI agents for bounded work under human supervision, with the interaction record kept in the repository. The intended workflow is to clarify requirements, document material architectural decisions, implement incrementally, run deterministic checks, review the result, and record observed evidence. The workflow should support a correct and maintainable API without adding unnecessary application complexity.

Integration tests will cover the response contract and meaningful alternative datasets. A real HTTP check of the chosen runtime is needed to verify the database lifecycle, which ordinary framework HTTP tests cannot establish on their own. Continuous integration and its exact quality checks will be defined as the implementation takes shape.

## Current status

The repository currently contains project context, challenge requirements, the original CSV, and a proposed technical spike. It does not yet contain the API, runnable setup, integration tests, or a completed runtime experiment. Commands for running the application and tests will be added here after they are implemented and verified.

For the current project direction, see [project context](docs/project-context.md). For the strict challenge requirements, see [challenge requirements](docs/requirements/challenge.md).
