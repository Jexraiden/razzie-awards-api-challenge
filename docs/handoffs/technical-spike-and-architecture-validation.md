# Handoff — Technical Spike and Architecture Validation

## 1. Project Context

The project is a RESTful API for retrieving Golden Raspberry Awards nominees and winners in the Worst Picture category.

The project is currently in its documentation and AI harnessing phase. The application, Dockerfiles, and runtime infrastructure have not yet been implemented.

The proposed technology stack is:

- **Language:** PHP
- **Framework:** Laravel
- **Application Server Integration:** Laravel Octane
- **Application Server:** FrankenPHP
- **Database:** SQLite in-memory
- **Development Environment:** Windows, WSL2 (Ubuntu), and Docker
- **Continuous Integration:** GitHub Actions
- **Continuous Deployment:** Deferred until the core project is completed, if time permits.

The project aims to demonstrate an AI-driven software engineering workflow supported by structured documentation, reusable agent skills, architectural decisions, automated validation, and quality gates.

## 2. Current Architectural Uncertainty

The proposed technology stack has not yet been experimentally validated against the project's in-memory database requirement.

Laravel Octane provides a long-lived application lifecycle. However, this does not necessarily guarantee that an SQLite in-memory database will remain available across HTTP requests, database reconnections, worker boundaries, or worker restarts.

SQLite in-memory databases are generally scoped to their underlying database connections. Consequently, the application lifecycle and database connection lifecycle must be investigated separately.

This uncertainty may directly affect the project's architecture, initialization strategy, infrastructure configuration, and technical requirements.

The proposed stack must therefore be treated as a candidate architecture rather than a fully validated architectural decision.

## 3. Proposed Approach

Introduce a **Technical Spike** before finalizing the Technical Requirements Document (TRD) and System Design.

A Technical Spike is a timeboxed engineering investigation designed to reduce uncertainty through experimentation and reproducible evidence.

Its purpose is to validate whether Laravel, Octane, FrankenPHP, and SQLite in-memory can satisfy the project requirements without introducing unnecessary architectural complexity.

The spike must remain separate from the production implementation.

## 4. Proposed Engineering Workflow

The recommended workflow is:

1. Establish the project context and challenge requirements.
2. Establish the minimum AI harness required to support the investigation.
3. Document the Technical Spike.
4. Execute the Technical Spike in an isolated environment.
5. Record experimental results and supporting evidence.
6. Evaluate the candidate architecture.
7. Record the resulting architectural decision in an ADR.
8. Finalize the TRD and System Design.
9. Establish the implementation plan.
10. Begin production implementation and continuous integration.

The Product Requirements Document (PRD) may be developed independently or in parallel, since functional requirements do not depend on the outcome of the Technical Spike.

This workflow is not intended to enforce a rigid waterfall process. Documentation and architectural decisions may evolve as new evidence becomes available.

## 5. Technical Spike Objectives

The investigation should evaluate the following hypotheses:

| ID  | Hypothesis                                                                                                            |
| --- | --------------------------------------------------------------------------------------------------------------------- |
| H01 | Laravel, Octane, FrankenPHP, and SQLite can operate together in the intended runtime environment.                     |
| H02 | An SQLite in-memory database can be initialized automatically during the appropriate application or worker lifecycle. |
| H03 | Database contents remain available across consecutive HTTP requests handled by the same worker.                       |
| H04 | Database behavior across multiple workers can be identified and reproduced.                                           |
| H05 | Concurrent HTTP requests return consistent results.                                                                   |
| H06 | Worker restarts and recycling do not permanently compromise data availability.                                        |
| H07 | Database contents can be automatically reconstructed from the provided CSV dataset.                                   |
| H08 | Database connection termination, purging, or recreation has predictable and manageable consequences.                  |

These hypotheses must be tested rather than assumed to be true.

## 6. Architectural Considerations

The API is expected to provide read-only access to a predefined dataset.

Consequently, sharing a single SQLite database instance across all workers may not be necessary.

Independent in-memory database instances per worker may constitute a valid architecture if:

- Every worker is initialized with the same dataset.
- Initialization is automatic and deterministic.
- HTTP responses remain consistent across workers.
- Worker recycling and restarts are handled appropriately.
- The solution complies with the original challenge requirements.
- The operational and resource overhead remains acceptable.

This is a candidate solution to investigate, not an approved implementation strategy.

## 7. Proposed Acceptance Criteria

The candidate architecture may be considered viable if the investigation demonstrates that:

- The application can start without manual database initialization.
- The dataset is available when the application begins accepting requests.
- Consecutive requests return consistent results.
- Requests handled by different workers return equivalent results.
- Concurrent requests do not produce database-related failures or inconsistent data.
- Worker restarts trigger an appropriate recovery or initialization mechanism.
- The database remains strictly in-memory, as required by the challenge.
- The experimental setup and results are reproducible.
- The solution does not introduce disproportionate complexity for the project's scope.

Failure to satisfy these criteria must trigger an architectural reassessment rather than an attempt to conceal or bypass the original requirements.

## 8. Documentation Requirements

Create a Technical Spike document using the repository's established documentation conventions.

Suggested location:

`docs/spikes/001-sqlite-in-memory.md`

Suggested title:

### Technical Spike 001 — SQLite In-Memory Lifecycle with Laravel Octane and FrankenPHP

The document should contain:

1. Objective
2. Background and Context
3. Scope
4. Out of Scope
5. Architectural Uncertainty
6. Hypotheses
7. Proposed Test Environment
8. Test Scenarios
9. Acceptance Criteria
10. Evidence Collection
11. Timebox
12. Results
13. Limitations
14. Conclusion
15. Next Steps
16. Related Documents

Results, conclusions, and experimental evidence must remain explicitly pending until the investigation has been executed.

The initial document status should be **Proposed**.

## 9. Evidence and Reproducibility

The Technical Spike should define how experimental evidence will be collected.

Potential evidence includes:

- PHP and dependency versions.
- Laravel, Octane, FrankenPHP, and SQLite versions.
- Runtime configuration.
- Worker configuration and identifiers.
- Database initialization logs.
- Database connection lifecycle observations.
- HTTP request and response samples.
- Concurrent request results.
- Worker restart and recovery results.
- Dataset consistency checks.
- Initialization time and memory consumption, where practical.

Evidence collection should remain proportionate to the project's scope. This investigation is not intended to become a comprehensive performance benchmark.

No experimental results, metrics, or successful outcomes may be fabricated.

## 10. Experiment Isolation

The experimental implementation must not be treated as production-ready code.

The approved isolation strategy uses both the dedicated `spike/sqlite-octane-frankenphp` branch and `experiments/sqlite-octane-frankenphp/`. The branch contains experimental work; the directory keeps its application, fixtures, commands, and evidence together. Bring reviewed findings and the resulting ADR to `main`. Decide whether to reuse any experimental code separately after the spike.

The canonical execution order, evidence minimum, early stop rules, and conclusion criteria are in [Technical Spike 001](../spikes/001-sqlite-in-memory.md). This handoff is a snapshot and should not be used as a competing checklist.

## 11. Relationship with ADRs

The Technical Spike and Architecture Decision Record serve different purposes.

The Technical Spike investigates whether an architectural approach is technically viable.

The ADR records the architectural decision, its rationale, considered alternatives, trade-offs, and consequences.

Once the investigation is completed, its findings should support an ADR concerning the application runtime and in-memory database lifecycle strategy.

The ADR should reference the Technical Spike as supporting evidence.

Do not mark the architectural decision as accepted before the necessary validation has been completed.

## 12. Timebox

Target an initial one-worker answer in 30–45 minutes, reassess after 90 minutes, and cap the investigation at two hours. The current allocation and early stop rule are maintained in [Technical Spike 001](../spikes/001-sqlite-in-memory.md). These are planning targets, not guaranteed execution times. A blocker should be recorded and reviewed before any extension.

## 13. AI Harness Integration

The Technical Spike should become part of the project's engineering knowledge base.

Its validated findings should inform subsequent AI agents responsible for:

- Architecture design.
- Technical requirements.
- Infrastructure configuration.
- Application implementation.
- Automated testing.
- Code review.
- Quality assurance.
- Documentation.

Agents must distinguish between proposed assumptions, experimentally validated findings, and accepted architectural decisions.

The documentation should support traceability between requirements, hypotheses, evidence, architectural decisions, and implementation tasks.

Only the minimum necessary AI harness should be required before conducting the investigation. Additional skills and quality gates may be refined based on the investigation's findings.

## 14. Instructions for the Documentation Agent

Your current assignment is limited to documentation.

Before making changes:

1. Inspect the existing repository structure.
2. Read the project context and original challenge requirements.
3. Read the existing agent instructions, documentation conventions, and relevant skills.
4. Identify existing architectural decisions and potential inconsistencies.
5. Adapt this handoff to the repository's established structure and terminology.

Then:

- Create the Technical Spike document.
- Define the proposed test scenarios and acceptance criteria.
- Incorporate the Technical Spike into existing engineering workflow documentation, where appropriate.
- Identify documentation that depends on the investigation's outcome.
- Preserve traceability between the Technical Spike and future architectural decisions.
- Clearly distinguish proposed assumptions from validated facts.
- Report any conflicting requirements, unresolved questions, or decisions requiring human approval.

### Constraints

- Write all documentation in English.
- Keep documentation concise, technically precise, and proportionate to the project's scope.
- Do not mention the company associated with the original technical challenge.
- Do not modify the original challenge requirements.
- Do not introduce unnecessary architectural patterns or infrastructure.
- Do not create Dockerfiles for this documentation assignment. The later spike may add an experimental Dockerfile if needed for a reproducible container run, as described in Technical Spike 001.
- Do not install dependencies.
- Do not scaffold the Laravel application.
- Do not execute the Technical Spike.
- Do not implement production code.
- Do not fabricate experimental evidence.
- Do not prematurely finalize architectural decisions.
- Do not overwrite existing documentation conventions without justification.

### Expected Deliverables

- A documented Technical Spike ready for execution by a subsequent agent.
- Relevant updates to existing project workflow documentation, if necessary.
- A summary of created and modified files.
- A list of unresolved questions, assumptions, and decisions requiring approval.
- A clear description of the next engineering step.

The expected outcome is a documented, reproducible investigation plan that can be reviewed and approved before any experimental implementation begins.
