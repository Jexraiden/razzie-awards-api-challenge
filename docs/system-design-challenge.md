# System Design — Razzie Awards API Challenge

## Scope and sources

This design describes the delivered local application for the [challenge](requirements/challenge.md). It imports Worst Picture nominees and winners from CSV and exposes the shortest and longest intervals between consecutive wins by producer. The challenge's introductory description mentions reading the movie list, while its specified API response is the interval result. The delivered API exposes that result; the former movie listing route was retired under [PRD 002](prds/002-retire-movie-listing-route.md). This records the project's scope interpretation, not an official interpretation by the evaluator. The [TRD](trd.md) defines the global stack and conventions; [ADR 001](adr/001-octane-sqlite-in-memory.md) defines the worker database lifecycle. A future production deployment has a separate design scope.

The delivered application lives in `app/` and runs locally through Docker Compose. It is a public, read-only REST API. The original CSV in `data/raw/Movielist.csv` remains unchanged. The CSV path is configurable so integration tests and local runs can use alternative datasets with the same schema and producer-separator convention.

## Component responsibilities

| Component | Responsibility |
| --- | --- |
| HTTP layer | Expose `GET /api/producer-award-intervals` as JSON and `GET /ready` for readiness. The retired `/api/movies` and `/api/producers/award-intervals` routes are unavailable. |
| CSV importer | Validate the full input, preserve source values, identify individual producers, and populate the worker's database. |
| Worker database lifecycle | Initialize SQLite in memory before serving requests, detect a recreated connection, and rebuild before handling a dynamic request. |
| Award query logic | Read winning films, derive distinct winning years for each producer, and calculate consecutive intervals and global extrema. |

These are the delivered responsibility boundaries.

## Data flow and integrity

```mermaid
flowchart LR
    CSV[Versioned CSV] --> Validate[Validate complete input]
    Validate --> Import[Import into worker-local SQLite memory]
    Import --> Awards[Producer award intervals]
    Awards --> JSON
```

The supplied CSV uses `year`, `title`, `studios`, `producers`, and `winner`. Its observed winner values are `yes` and empty. Alternative datasets are expected to retain this schema and the same producer-separator convention, while row order, films, years, winners, and producer combinations may vary. The importer rejects an invalid year, missing required field, unknown winner value, or producer value that cannot be interpreted under the agreed convention. It rejects the entire input rather than making partial data available.

Preserve the original producer cell. Identify individuals by comma and the standalone word `and`, trimming surrounding spaces from each resulting name. Do not split a word merely because its letters contain `and`. Producer identity is exact after this edge trimming; do not merge different case, accents, or spellings. Names containing a literal separator require an additional input convention and are outside this CSV contract.

On worker startup, build the schema and import the selected CSV before the worker serves data. Before dynamic request handling, verify that the current connection still has the expected schema; if it does not, rebuild from the configured CSV. Initialization and recovery must make a complete dataset available or fail. A failed startup prevents successful service; failed recovery logs the cause and returns HTTP 503 without internal details or partial results. The schema check covers the lost-schema case demonstrated in the spike; it is not by itself a full integrity proof. These behaviors follow [ADR 001](adr/001-octane-sqlite-in-memory.md).

## Award interval rules

1. Only winning films contribute to producer award histories.
2. For each producer, treat multiple winning films in the same year as one winning year.
3. Sort each producer's distinct winning years chronologically. Calculate intervals only between adjacent years in that sequence.
4. Across all producers' valid intervals, include every entry tied for the shortest interval in `min` and every entry tied for the longest in `max`. Use a stable, documented ordering independent of CSV row order.
5. If there are no valid intervals, return `{"min": [], "max": []}`. If there is exactly one valid interval, it appears in both arrays.

The result entries follow the exact field names and shape in the [challenge response format](requirements/challenge.md#api-response-format). The sample values there are illustrative, not expected results for the supplied CSV.

## Verification boundaries

The PHPUnit integration tests check the required interval response, ties, reversed CSV row order, multiple producers, duplicate wins in one year, the empty and single-interval cases, invalid input, and the retired routes' HTTP 404 responses. The supplied CSV and independent synthetic fixtures provide separate evidence. Framework HTTP tests verify application behavior; real HTTP checks against Docker Compose are also required for startup, recycling, connection recreation, and failed recovery because framework tests do not exercise the Octane worker lifecycle. The [review contract](engineering/review-contract.md) and [quality gates](engineering/quality-gates.md) govern the local reviewer and CI.

## Design limits

This design describes the delivered local system and does not define throughput or availability targets, deployment topology, or a production image. The isolated spike supports the accepted lifecycle decision; the delivered application's integration tests validate award calculations with the supplied CSV and alternative datasets.

## Proposed production deployment

This section is a proposal for a small, public, read-only API consumed by a website. It has not been implemented or validated as a production deployment. The starting point is a managed container service with a small number of replicas and room to scale horizontally. Keep the application and a fixed CSV version together in each release image so every worker in that release imports identical data. Publish CSV changes as new releases. Decide whether the brief overlap of old and new replicas during rollout is acceptable before choosing a rollout strategy.

```mermaid
flowchart LR
    Browser[Website or API client] --> Router[Public HTTPS router]
    Router -->|Traffic after readiness| Replicas

    subgraph Service[Managed container service]
        Replicas[Application replicas]
        Replicas --> Workers[Octane workers]
        Database[Worker-local SQLite in memory]
        Replicas -->|GET /ready| Readiness[Readiness check]
    end

    Release[Versioned release image with CSV] -->|Deploy same version| Replicas
    Workers -->|Import on startup or recovery| Database
    Replicas -->|Logs and metrics| Monitoring[Platform monitoring and alerts]
    OpenAPI[Versioned OpenAPI description] --> Docs[Interactive API documentation]
    Browser -.-> Docs
```

Each worker must finish its import before receiving traffic. Use `/ready` to gate traffic and allow enough startup time for the measured import duration. New replicas add capacity only after importing their own copy, so autoscaling cannot remove an immediate traffic spike. Set a minimum replica count and scaling thresholds from observed traffic and startup measurements. The existing local spike does not establish production capacity or import time for larger CSV files.

Start without a shared response cache: the query already reads worker-local memory, and no production latency target or measurement justifies another service. If latency becomes a problem, measure endpoint duration and request volume first, then profile CSV import separately from request-time database checks and interval calculation. Improve the measured bottleneck and retest with representative data and concurrent traffic. Consider an in-process cache for repeated results only if it materially reduces request cost; tie cached values to the CSV release version and clear them on worker restart. Consider a shared cache such as Redis only if cross-replica reuse provides a measured benefit that outweighs its operating cost and failure modes.

Maintain a versioned OpenAPI description of the public routes and responses, reviewed against the implementation and tests. An interactive documentation page can use that description; public read-only routes do not require an API token. Send structured application logs to the hosting platform, including import and recovery failures and the CSV release version. Monitor startup and import duration, readiness failures, HTTP 503 responses, endpoint latency, and worker restarts. Add a small dashboard and alerts when operating the deployed service. Before production rollout, define acceptable latency, availability, CSV size and update frequency, and whether mixed release responses during rollout are acceptable.
