# TRD — Technical Requirements Document

> Global technical document for the project. Created and updated through the `write-trd` skill.
> Automatically loaded by `preparar-execucao` and `implementar-task` as global context.
> Low granularity: covers what is global and stable. Fine-grained rules belong in ADRs.

---

## Stack

| Dimension | Value |
| --- | --- |
| Main language | `<language and version>` |
| Runtime / platform | `<e.g., Node.js 20, JVM 21, Python 3.12>` |
| Main framework | `<e.g., Next.js 14, Spring Boot 3, FastAPI>` |
| Database | `<e.g., PostgreSQL 16, MongoDB 7, SQLite>` |
| Build tools | `<e.g., Vite, Maven, Poetry>` |
| Package manager | `<e.g., npm, pnpm, pip, cargo>` |

---

## Architecture

### Architectural pattern

`<e.g., MVC, hexagonal, modular monolith, serverless, event-driven>`

Brief explanation of why this pattern was adopted (1–2 lines):

### Main directory structure

```
<root>/
├── <directory>  # responsibility in one line
└── <directory>  # responsibility in one line
```

### Main modules / layers

| Module | Responsibility |
|---|---|
| `<module>` | `<one line>` |

---

## Nonfunctional Requirements

<!-- Measurable, concrete requirements defining the global engineering challenge.
     Avoid vagueness: "fast" is not a requirement; "p95 < 200 ms" is.
     A GLOBAL, cross-cutting NFR belongs here; an NFR specific to a feature (with a business
     reason) belongs in that feature's PRD (§5a Acceptance Criteria), not the TRD.
     If a requirement does not apply, write "Not defined" — do not omit the row. -->

| Dimension | Requirement |
| --- | --- |
| Performance | `<e.g., response p95 < 200 ms for read endpoints>` |
| Availability / SLA | `<e.g., 99.9% uptime; RPO 1 h; RTO 4 h>` |
| Scalability | `<e.g., support up to 10,000 concurrent users without degradation>` |
| Security | `<e.g., HTTPS required; sensitive data encrypted at rest (AES-256)>` |
| Observability | `<e.g., distributed traces via OpenTelemetry; structured JSON logs>` |

---

## External Dependencies

<!-- List third-party APIs, infrastructure services, and internal systems that impose
     an SLA, rate limit, data contract, or behavior affecting architectural decisions.
     DO NOT list build dependencies (libraries from the lockfile) — those are inferred automatically.
     If there are no relevant external dependencies, write "None". -->

| Service / System | Type | Relevant constraint | Owner |
| --- | --- | --- | --- |
| `<e.g., Stripe API>` | `<e.g., REST>` | `<e.g., rate limit 100 req/s; webhook with automatic retry>` | `<e.g., external>` |
| `<e.g., Redis>` | `<e.g., SDK>` | `<e.g., maximum TTL 24 h; no persistence in staging>` | `<e.g., internal — infrastructure>` |
| `<e.g., Auth Service>` | `<e.g., JWT / OAuth 2.0>` | `<e.g., token expires in 1 h; refresh required via httpOnly cookie>` | `<e.g., internal — auth team>` |

---

## Conventions

### Tests

| Item | Value |
| --- | --- |
| Framework | `<e.g., Jest, pytest, JUnit, cargo test>` |
| Full command | `<e.g., npm test, pytest tests/, cargo test>` |
| Minimum coverage | `<e.g., 80% of lines, or "not defined">` |
| Strategy | `<e.g., unit + integration; no automated E2E>` |

### Code style

- **Linter:** `<e.g., ESLint, Ruff, Clippy>`
- **Formatter:** `<e.g., Prettier, Black, rustfmt>`
- **Naming conventions:** `<e.g., camelCase for functions, PascalCase for classes>`

### Error handling

`<Describe the adopted pattern, e.g., "Domain errors are explicit types; infrastructure errors are logged and rethrown as generic errors for the API layer">`

### Logging

- **Format:** `<e.g., structured JSON, plain text>`
- **Default level:** `<e.g., INFO in production, DEBUG in development>`
- **Library:** `<e.g., pino, winston, slog, tracing>`

### Authentication / authorization

`<Describe the pattern, e.g., "JWT with refresh token; role-based authorization in middleware" — or "Not applicable">`

---

## Global Decisions (ADRs)

<!-- Progressive reference: list each ADR with title, date, status, and link.
     Do not inline content — ADRs may be long and change independently of the TRD.
     Obsolete ADRs must be visually marked (~~strikethrough~~ in the Title column). -->

| # | Title | Date | Status | Link |
|---|-------|------|--------|------|
| — | *(no ADRs recorded)* | — | — | — |
