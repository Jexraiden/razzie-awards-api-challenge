# System Design — Razzie Awards API Challenge

## Scope and sources

This design covers the local application required by the [challenge](requirements/challenge.md). It supports reading Worst Picture nominees and winners and obtaining the shortest and longest intervals between consecutive wins by producer. A separate future design may consider a scaled production deployment. The [TRD](trd.md) defines the global stack and conventions; [ADR 001](adr/001-octane-sqlite-in-memory.md) defines the worker database lifecycle.

The production application lives in `app/` and runs locally through Docker Compose. It is a public, read-only REST API. The original CSV in `data/raw/Movielist.csv` remains unchanged. The CSV path is configurable so integration tests and local runs can use alternative datasets with the same schema and producer-separator convention.

## Component responsibilities

| Component | Responsibility |
| --- | --- |
| HTTP layer | Present read-only nominee and winner resources and the required interval result as JSON. |
| CSV importer | Validate the full input, preserve source values, identify individual producers, and populate the worker's database. |
| Worker database lifecycle | Initialize SQLite in memory before serving requests, detect a recreated connection, and rebuild before handling a dynamic request. |
| Award query logic | Read winning films, derive distinct winning years for each producer, and calculate consecutive intervals and global extrema. |

These are responsibility boundaries, not prescribed classes, tables, or route names.

## Data flow and integrity

```mermaid
flowchart LR
    CSV[Versioned CSV] --> Validate[Validate complete input]
    Validate --> Import[Import into worker-local SQLite memory]
    Import --> Reads[Read-only nominee and winner queries]
    Import --> Awards[Producer award intervals]
    Reads --> JSON[JSON responses]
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

Use PHPUnit integration tests to check nominee and winner reads, the required interval response, ties, reversed CSV row order, multiple producers, duplicate wins in one year, the empty and single-interval cases, and invalid input. The supplied CSV and independent synthetic fixtures provide separate evidence. Framework HTTP tests verify application behavior; real HTTP checks against Docker Compose are also required for startup, recycling, connection recreation, and failed recovery because framework tests do not exercise the Octane worker lifecycle. The [review contract](engineering/review-contract.md) and [quality gates](engineering/quality-gates.md) govern the local reviewer and CI.

## Design limits

This design does not prescribe endpoint paths, pagination, internal tables, or class names; those belong in the implementation specification. It does not define throughput, availability targets, deployment topology, or a production image. The isolated spike supports the accepted lifecycle decision but did not test the final award calculation. The production application must validate that calculation with integration tests and datasets beyond the original CSV.
