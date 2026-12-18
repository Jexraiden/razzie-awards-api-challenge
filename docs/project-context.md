# Project Context

## Project Overview

**Project name:** Razzie Awards API Challenge

**Project type:** Backend technical challenge

**Primary language:** English

The project consists of developing a RESTful API for retrieving nominees and winners of the Worst Picture category of the Golden Raspberry Awards.

The original functional requirements and acceptance criteria are documented in [challenge.md](requirements/challenge.md).

## Source Dataset

The original CSV dataset provided with the challenge is stored in `data/raw/`.

The dataset is the authoritative source of input data and must be preserved in its original form.

Its structure, content, data quality, and potential inconsistencies must be evaluated during requirements analysis and technical planning.

Any required data cleaning, normalization, or transformation must be performed without modifying the original dataset.

The data import and initialization strategy will be determined during architectural planning, in accordance with the challenge requirements.

## Project Objectives

The project has two primary objectives:

- Deliver a functional, reliable, maintainable, and reproducible RESTful API that satisfies the challenge requirements.
- Demonstrate an AI-driven software engineering workflow supported by structured context, explicit constraints, automated feedback, and measurable quality controls.

The project should demonstrate not only the ability to generate software using AI, but also the ability to establish an engineering environment in which AI agents can produce, validate, review, and improve their work systematically.

## Engineering Approach

The project will follow an AI-driven software engineering approach, incorporating the following practices where appropriate:

- Context engineering.
- Harness engineering.
- Specification-driven development.
- Automated testing and validation.
- Incremental implementation.
- Architectural decision recording.
- Continuous integration.
- Requirements traceability.
- Evidence-based quality assessment.

AI agents are expected to participate throughout the software development lifecycle, including requirements analysis, planning, architecture, implementation, testing, documentation, and review.

The human operator is responsible for establishing objectives, approving relevant decisions, resolving ambiguities, and supervising the engineering process.

## Initial Technology Direction

The following technologies have been selected as the initial technical direction:

| Component | Technology |
| --- | --- |
| Programming language | PHP |
| Application framework | Laravel |
| Application runtime | Laravel Octane |
| Database | SQLite |
| Containerization | Docker |
| Version control | Git |
| Repository hosting | GitHub |
| Continuous integration | GitHub Actions |

Specific versions, dependencies, runtime configurations, and supporting tools will be determined during technical planning.

The proposed technology stack must be validated against the challenge requirements before architectural decisions are finalized.

## Development Environment

The primary development environment consists of:

- Windows as the host operating system.
- WSL2 with Ubuntu as the Linux development environment.
- Docker for containerized services and application execution.
- Visual Studio Code with WSL integration.
- OpenAI Codex as an AI coding agent.

The project should remain reproducible and should not depend on the original developer's local environment.

## Quality Objectives

The project should prioritize:

- Functional correctness.
- Maintainability.
- Simplicity.
- Reliability.
- Reproducibility.
- Testability.
- API consistency.
- Appropriate performance.
- Clear technical documentation.

Quality should be assessed through objective and reproducible evidence whenever possible.

Specific quality metrics, thresholds, validation tools, and quality gates will be defined during the planning and harness design phases.

## Documentation Strategy

Documentation should be concise, purposeful, and maintained alongside the implementation.

The documentation strategy should support:

- Requirements analysis and traceability.
- Architectural and technical decisions.
- System design.
- AI harness configuration and engineering workflow.
- Quality assurance and validation.
- Implementation planning.
- Application setup and execution.

The exact documentation structure and required artifacts will be determined during brainstorming and technical planning.

Documentation should avoid unnecessary duplication and excessive process overhead.

## Continuous Integration and Delivery

Continuous integration will be established using GitHub Actions.

The CI pipeline should provide automated feedback and enforce the quality gates defined during technical planning.

Continuous deployment is not an initial priority. Deployment automation and a publicly accessible demonstration may be considered if time permits and the core requirements have been satisfied.

## Constraints and Priorities

- The challenge requirements take precedence over optional engineering improvements.
- The project must remain proportional to the complexity of the problem.
- Additional dependencies and architectural abstractions should have a clear justification.
- Engineering decisions should favor simplicity without compromising correctness or maintainability.
- All project artifacts must be written in English.
- The public repository must not disclose the identity of the organization that provided the challenge or any confidential information.
- The AI engineering workflow should support delivery rather than become an independent project.
- The original source dataset must remain unmodified. Synthetic test fixtures and generated datasets must be maintained separately.

## Known Technical Risks

### SQLite In-Memory Database and Laravel Octane

The interaction between SQLite in-memory databases and Laravel Octane's long-lived worker processes requires investigation.

The following aspects must be evaluated:

- Database connection lifecycle.
- Data availability across HTTP requests.
- Data consistency across application workers.
- Database initialization and data loading.
- Application restart behavior.
- Compatibility with the original challenge requirements.

The proposed solution must be validated through reproducible experiments before the architecture is finalized.

## Initial Project Phase

The project is currently in the discovery and preparation phase.

The next activity is a structured brainstorming session intended to establish:

- Requirements understanding.
- Technical risks and assumptions.
- Architectural direction.
- AI harness design.
- Documentation requirements.
- Quality assurance strategy.
- Implementation approach.
- Delivery priorities.
- Source dataset analysis and data import requirements.

The initial project context provides direction but does not replace the original challenge requirements or subsequent architectural decisions.
