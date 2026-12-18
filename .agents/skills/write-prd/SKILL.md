---
name: write-prd
description: >
  Creates and edits high-level Epics and feature PRDs, choosing one artifact type per run.
  Use to formalize an initiative, Epic, MVP, or vision that coordinates multiple capabilities;
  to create or refine requirements for a feature; or to assess granularity and propose the
  decomposition of an Epic. Epics preserve research, outcomes, and candidate capabilities
  without generating PRDs. PRDs specify behavior and business rules without detailing
  architecture or implementation.
---

# Write PRD

Entry point for two product artifacts:

- **Epic** — high-level direction for an outcome that may involve multiple capabilities.
- **PRD** — self-contained unit of behavior and business rules for one feature.

## Hard gate: one workflow per run

Choose **Epic or PRD before generating or editing any file**. One run creates or edits at most one artifact and then ends. Moving from Epic to decomposition, from decomposition to PRD, or from one PRD to another requires a new explicit request.

- The Epic workflow does not create or edit PRDs.
- The PRD workflow does not create, replan, or update Epics.
- Decomposing an Epic produces only a proposal in the conversation; it changes no files.

## Workflow selection

### Epic

Choose Epic when the request explicitly mentions an Epic or initiative, or describes an MVP, vision, or broad outcome comprising capabilities that deliver distinct parts of the same goal.

If the user asked for a PRD but the input contains several self-contained features joined by a common outcome, do not generate the PRD or child documents. Explain the boundary and propose working at the Epic level first. Wait for confirmation.

After choosing this workflow, read [`references/epic-workflow.md`](references/epic-workflow.md). Read its template only when generating or editing an Epic.

### PRD

Choose PRD when the request describes a self-contained feature: a set of behaviors and rules whose decisions make sense together and deliver an observable outcome.

If the input mixes features without a real unifying outcome, propose separate PRDs and wait for the user to choose one. A dependency or sequence between features does not prevent separating them; real dependencies belong in `depends_on`.

After choosing this workflow, read [`references/prd-workflow.md`](references/prd-workflow.md). Read its template only when generating or editing a PRD.

### Granularity test

For each candidate part, ask:

1. Does it make sense as a recognizable capability or feature?
2. Does it deliver an observable outcome without absorbing the rules of other parts?
3. Can its decisions mature separately?

Parts that pass are separable. If they share a broader goal, the set is an Epic candidate. Otherwise, they are independent PRDs. Rules, exceptions, and controls that only make a feature correct stay in the same PRD.

## Shared protocol

1. Identify creation, editing, analysis, or decomposition before loading the workflow.
2. Inspect the project and existing artifacts before asking about discoverable facts.
3. Ask a single closed question only when a gap would make the artifact unusable or Epic versus PRD remains materially ambiguous.
4. In creation and editing modes, produce a complete draft. Mark inferred content with `*(assumption — confirm or correct)*`; use “To be defined” only when the user explicitly defers the decision.
5. Keep behavior, intent, and business reasons in product artifacts. Stack, architecture, and global NFRs belong in the TRD; durable technical decisions belong in ADRs; technical decomposition and execution order belong in PLAN/TASKS.
6. Present the draft, refine it until approved, save according to the chosen workflow, and stop.

## Input

The user may provide a problem, opportunity, envisioned solution, evidence, constraints, references, or an existing file. `$ARGUMENTS`, when present, is the initial description.
