# Initial Project Handoff

**Recorded:** December 2026
**Status:** Initial definition; no implementation was validated in the conversation that produced this handoff.

## 1. Purpose and instructions for the next agent

This is a backend hiring challenge. The primary goal is a correct, simple, robust solution. The educational goal is to deepen software engineering with AI: AI produces code and documentation under human supervision, decisions, and validation. The process should be demonstrable and reusable. Do not confuse process sophistication with software complexity.

Read this handoff and the [challenge requirements](../requirements/challenge.md) before acting. Distinguish requirements, confirmed decisions, proposals, and hypotheses. Inspect the actual environment and repository before assuming their state. Do not implement everything at once: propose stages, acceptance criteria, and approval points. The next step described in this snapshot was to define a lean AI engineering strategy and validate the runtime, rather than start full implementation before aligning on a plan. Update canonical documents as decisions are approved; this handoff is a snapshot, not a permanent second source of truth.

## 2. Time and effort budget

- **External deadline:** A delivery date was being discussed; confirmation was still pending. Confirm the current deadline before planning.
- **Internal target:** Aim to finish early and reserve the final period for contingency.
- **Availability:** Limited daily time, including some weekend availability, alongside other commitments. Do not assume full-time work.
- **Base budget:** 25 hours, with a target of roughly 20 hours. Up to 10 additional hours only if needed. Do not expand scope simply because time remains.

| Activity                           |     Budget |
| ---------------------------------- | ---------: |
| Study and experimentation          |        4 h |
| TRD and acceptance criteria        |        1 h |
| System design and ADRs             |        2 h |
| Context engineering and skills     |        2 h |
| Planning and quality sensors       | 1 h 30 min |
| Environment                        | 1 h 30 min |
| AI implementation                  |        3 h |
| Integration tests                  |        3 h |
| CI                                 |        2 h |
| Review, documentation, and metrics |        2 h |
| Contingency                        |        3 h |
| **Total**                          |   **25 h** |

Indicative sequence: requirements and architecture; context and implementation; implementation and tests; CI, review, and documentation; early validation and delivery; contingency. Record actual time, including study, without inventing measurements.

## 3. Original challenge requirements

**Primary source:** The original two-page backend challenge document. Keep any original source document separate and respect its confidentiality. The project's canonical English requirements are available at [challenge.md](../requirements/challenge.md). Summary:

- Build a RESTful API to read nominees and winners in the Golden Raspberry Awards' Worst Picture category.
- Read the movie CSV and insert the data into a database at application startup.
- Return the producer or producers with the longest interval between consecutive awards and those with the shortest interval.
- Follow Level 2 of the Richardson Maturity Model for REST.
- Implement integration tests only, ensuring results agree with the supplied data.
- Use an embedded, in-memory DBMS (for example, H2 or SQLite), without installing an external database.
- Provide a README with instructions for running the project and integration tests; put the source code in a Git repository.
- AI use is mandatory and evaluated; keep a record of interactions in the repository (logs, prompts/skills, or conversation history).
- Code quality and performance are evaluated as in a traditional code review.
- Evaluators will use other datasets: do not hardcode results or depend on CSV row order.

**Response contract:** This example is illustrative, not a real result.

```json
{
  "min": [
    {"producer": "Producer 1", "interval": 1, "previousWin": 2008, "followingWin": 2009},
    {"producer": "Producer 2", "interval": 1, "previousWin": 2018, "followingWin": 2019}
  ],
  "max": [
    {"producer": "Producer 1", "interval": 99, "previousWin": 1900, "followingWin": 1999},
    {"producer": "Producer 2", "interval": 99, "previousWin": 2000, "followingWin": 2099}
  ]
}
```

The original document does not define the endpoint URI, exact CSV format, invalid-input behavior, or all normalization rules. The CSV was not available in the conversation that produced this snapshot; check the local environment before assuming it is absent. A PHP requirement was communicated separately from the challenge document.

## 4. Decisions and scope

**Confirmed by the project owner:** PHP; Laravel + Octane; embedded in-memory SQLite; GitHub Actions initially for CI only; concise but detailed documentation with metrics; system design; CD only later if there is time for deployment.

**Proposed, not final:** FrankenPHP as the Octane runtime; one initial worker; Docker (the usual development environment); PHPStan/Larastan, Pint, Pest or PHPUnit; Markdown/Mermaid; GitHub PRs with required checks where available; human approval of merges. Validate exact versions and tools.

**Required:** Every requirement in the challenge document, robust results, integration tests only, and an AI interaction record.

**Priority differentiators:** TRD, system design, ADRs, context, stages, skills, quality sensors, independent review, CI, reproducibility, and metrics.

**Optional:** Public deployment, CD, Swagger/OpenAPI, a health endpoint, post-deployment smoke test, detailed benchmarks. Do not present these as requirements. Render, Railway, and Koyeb were considered, but plans and availability were not verified at this stage. GitHub Pages is static and cannot run a PHP backend; conventional Cloudflare Pages/Workers are not a suitable persistent PHP runtime. Verify permission before publishing the dataset, challenge materials, or a public deployment.

**Out of scope:** Kubernetes, a custom frontend, a custom agent orchestrator, a custom sensor framework, distributed architecture, and unnecessary abstractions. Conventional PostgreSQL, MongoDB, and MySQL deployments do not satisfy the embedded DBMS requirement; Docker does not change that.

## 5. Environment and tools

The working setup was Windows + WSL2 Ubuntu, with Docker, VS Code, and the Codex extension used from Ubuntu. Consider Codex CLI inside WSL without requiring a move away from the extension. Prefer keeping the repository in the Linux filesystem (for example, `~/projects/...`). Check actual PHP, Docker, Git, Node/npm, and Composer installations and versions before installing or changing tools. Do not assume Codex can access ChatGPT project history. Use versioned local files to bridge sessions. Do not put credentials, tokens, or personal data in published logs. Do not disable the sandbox or grant broad permissions merely for convenience; access to the Docker socket carries significant privileges.

## 6. Technical research: SQLite + Octane

Earlier research found evidence of feasibility, **not experimental validation** of the exact combination.

- SQLite `:memory:` lasts while the connection holding it stays open; separate ordinary connections have separate databases. Shared cache within one process is possible but is not initially necessary.
- Traditional PHP recreates application context per request; importing on every request does not meet the intent of startup loading. Running `php artisan migrate` in a separate process does not preserve an in-memory database for a worker.
- Octane keeps the application in memory; providers initialize at worker boot. A Laravel discussion reports connection reuse per worker. In Octane 2.x configuration, `DisconnectFromDatabases` is commented out by default under `OperationTerminated`; `GiveNewApplicationInstanceToDatabaseManager` updates the application reference. Confirm this in the installed version; do not assume it guarantees the same PDO connection on every code path.
- Proposed ADR: initialize the schema and import the CSV in the `WorkerStarting` event, using the connection actually used by the worker. Alternative: `ServiceProvider::boot()`, with the risk of also running in Artisan commands. Investigate whether the listener and manager keep the connection correctly in the selected runtime.
- Each worker has an independent dataset copy. This is acceptable for a read-only API; one worker reduces cost and complexity. Recycling (consulted documentation mentions a default of 500 requests) must rebuild the database; do not disable it by default. The CSV is the reconstruction source.
- Candidate command: `php artisan octane:start --server=frankenphp --workers=1`. For a recycling experiment, add `--max-requests=3`. Confirm options and dependencies in the selected version.

**Spike timing:** target an initial one-worker answer in 30–45 minutes, reassess after 90 minutes, and cap the investigation at two hours. The current execution plan and conclusion criteria are in [Technical Spike 001](../spikes/001-sqlite-in-memory.md).

1. Start the real runtime with in-memory SQLite and a small synthetic dataset.
2. Confirm schema creation and import at startup, then make several real HTTP requests successfully.
3. Observe startup and worker logs or identifiers to show there is no per-request import.
4. Force recycling and confirm reconstruction and consistent results.
5. Restart with a different CSV and check new results; test an invalid CSV and an observable startup failure.
6. Record commands, versions, evidence, result, and decision in an ADR. If it fails, investigate an alternative Octane-compatible runtime; if needed, discuss a change with the project owner without violating requirements.

Laravel `$this->getJson()` tests alone do not exercise Octane's real lifecycle. Include an HTTP integration test against the real runtime in CI to cover this risk.

**Earlier research references:**

- <https://github.com/laravel/framework/discussions/42108>
- <https://laravel.com/docs/12.x/octane>
- <https://github.com/laravel/octane/blob/2.x/config/octane.php>
- <https://www.sqlite.org/inmemorydb.html>
- <https://github.com/michael-rubel/laravel-octane-best-practices>
- <https://www.galahadsixteen.com/blog/from-zero-to-35m-the-struggles-of-scaling-laravel-with-octane>

These are starting points; verify versions and sources before writing a final ADR. No spike was run in the conversation that produced this snapshot.

## 7. Preliminary system design

A small, self-contained, read-only monolith. HTTP client → Octane → REST route/controller → calculation service → SQLite. CSV → worker initializer → schema/import → SQLite. One container, no external database server, and no persistent database volume required. The CSV must be accessible at startup.

The system design should cover overview, components, lifecycle, data model, flow, API, algorithm, errors, performance, infrastructure, and trade-offs. Use Mermaid diagrams where helpful. Do not freeze classes, Eloquent versus PDO/Query Builder, or schema before design. Candidate URI: `/api/awards/intervals`; `/health` and `/docs` are optional.

Clarify rules for multiple producers and actual delimiters, spaces and special characters, winners versus nominees, producers with one or several wins, global and same-producer ties, wins in the same year, duplicates, lack of intervals, invalid data, and deterministic ordering. Do not turn hypotheses into challenge requirements. Intervals must be between sorted consecutive wins, not first and last: 2000, 2003, 2010 → 3 and 7, never 10 as a consecutive interval. Compare SQL calculation (for example, window functions) with PHP calculation and their complexity without deciding prematurely.

## 8. AI engineering methodology

Use specification-driven development, context engineering, harness engineering, evaluation-driven development, and human-in-the-loop review. AI executes bounded tasks; the project owner supervises, learns, and approves. Do not build custom agent infrastructure.

Workflow: original source → TRD/acceptance → design/ADRs → task plan → implementing agent → deterministic quality sensors → independent review in a separate session → corrections → human approval → merge. Repeat per task. Provide only relevant context, point to canonical sources, and record evidence and handoffs. Do not claim success without observed results.

Proposed skills (up to four; consolidate if needed): Requirements Analyst (requirements and ambiguities), Task Implementer (scope and execution), Quality Evaluator (sensors and evidence), Independent Code Reviewer (semantic review). For Codex, consider `.agents/skills/<name>/SKILL.md` and validate conventions against the installed version. Simultaneous agents are not required; independent sessions are enough.

Operating rules: timeboxing, progressive elaboration, fail fast, reuse first, evidence over confidence, context on demand, freeze new features after day 3, and human approval for material decisions. Do not start deployment, public pushes, or actions involving credentials without authorization.

## 9. Proposed documentation

Consolidate these where useful to avoid bureaucracy:

- `README.md`: setup, tests, presentation, and limitations.
- `AGENTS.md`: standing instructions, context map, conventions, and validation commands.
- `docs/trd.md`: identifiable requirements, rules, ambiguities, and acceptance criteria.
- `docs/system-design.md`: how the system works, diagrams, and contract.
- `docs/adrs/`: reasons for important decisions; context, alternatives, decision, consequences, validation, and status.
- `docs/plan.md`: stages, tasks, dependencies, priorities, and Definition of Done.
- `docs/ai-workflow.md`: methodology, roles, boundaries, and handoffs.
- `docs/evaluation.md`: sensors, requirement/test matrix, and quality gates.
- `docs/worklog.md`: estimated and actual time, study, experiments, progress, and evidence.
- `docs/metrics.md` and `docs/retrospective.md`: results and lessons learned; these can be combined with the worklog to save time.
- `docs/ai-logs/`: actual prompts, interactions, skills, decisions, and corrections; sanitize secrets and personal data.
- `.agents/skills/`: local skills, if adopted.

This is an indicative structure, not a mandatory file list. Avoid duplication: TRD = what; design = how; ADR = why; plan = order; evaluation = how to prove it. The handoff does not replace `AGENTS.md`. Do not automatically publish this private handoff; extract only pertinent technical context.

## 10. Quality sensors, tests, and CI

Prioritize deterministic sensors: integration tests with alternative datasets, JSON contract checks, static analysis, linting, dependency audit, build, and an HTTP test of the real runtime. Add independent review of requirements, architecture, and documentation. Do not add unit tests (an explicit constraint). Metamorphic integration tests are candidates: reordering CSV rows should not change the semantic result. Review expected outputs independently; do not derive them from the algorithm under test.

GitHub Actions CI: Composer validate/install, Pint check, PHPStan/Larastan, Composer audit, integration tests, build, and HTTP smoke test where feasible. Use required checks for PRs if the plan and repository support them. The agent fixes failures; a human decides whether to merge. GitHub does not allow formal approval of one's own PR: do not set an impossible requirement for a sole maintainer. CD is outside the initial budget. Do not hide failures or change criteria merely to make checks pass.

## 11. Metrics and evidence

For each task, record: ID; category (study, experiment, specification, AI execution, review, rework); estimate; actual human time and elapsed time when distinguishable; result; evidence; interventions; correction cycles; and the sensor that found a problem. Avoid double-counting concurrent activities.

Candidate metrics: requirements met/total; tests passed/total; static-analysis failures; startup and response time (if measured under recorded conditions); tasks approved on first attempt/total evaluated; correction cycles; human interventions; problems found by each sensor or review; study and rework time; estimated versus actual. Do not invent numbers or treat first-pass rate as a standalone productivity measure. The retrospective should record benefits, limitations, trade-offs, and what would differ in a larger project.

## 12. Phases and next step

0. **Project Definition:** Nearly complete in the original conversation; confirm the current external deadline.
1. **AI Engineering Strategy:** Next step in the original plan: define a minimal workflow and context/validation rules.
2. **Requirements Engineering:** TRD, criteria, ambiguities, and CSV inspection.
3. **System Design:** Spike, ADRs, and architecture.
4. **Implementation Planning:** Tasks and quality sensors.
5. **Implementation:** AI produces the application and integration tests.
6. **Continuous Integration:** Checks and PRs.
7. **Delivery:** Clean environment, review, README, logs, and retrospective.
8. **Deployment:** Optional, only if time remains and authorization is given.

Pending at the time of the original conversation: PHP/Laravel/Octane versions, actual runtime, CSV and ambiguous rules, test framework, quality tools, final docs/skills structure, repository visibility, and deadline confirmation. No code, CI, deployment, or tests were run in that conversation. Inspect the current repository for subsequent progress.

## 13. Resumption prompt

> Read this handoff and the available challenge requirements in full. Inspect the repository and environment in read-only mode. Summarize confirmed decisions, hypotheses, pending items, and the time budget. Propose Phase 1 (AI Engineering Strategy) with minimal artifacts, acceptance criteria, quality sensors, and estimated time, respecting the confirmed external deadline and 25-hour base budget. Do not implement the API or change files before we align on the plan. Record uncertainties explicitly.

## 14. Additional Codex workflow references

- <https://developers.openai.com/cookbook/examples/codex/iterating-development-workflows-with-codex> — context conventions and execution phases.
- <https://developers.openai.com/blog/skills-agents-sdk> — local skills and repeatable workflows.
- <https://developers.openai.com/pt-BR/docs/sandboxing> — sandbox and approval boundaries in WSL2.

These references were added while preparing the original handoff; they do not represent approved decisions.
