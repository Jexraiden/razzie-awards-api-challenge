# PRD Workflow

Read this reference only after `SKILL.md` selects **PRD**. This workflow creates or edits a self-contained document of behavior and business rules for one feature.

## Role of the PRD

The PRD is the human source of feature intent and controls its lifecycle through `status` and `depends_on`. Implementation derives SPEC/PLAN/TASKS from the PRD; stack, architecture, conventions, and global NFRs come from the TRD and ADRs.

PRDs with `status: completed` are immutable historical records. A later change opens a new PRD and may reference the previous one.

## Operation

- **Creation** — new feature without a reference to an existing PRD.
- **Editing** — reference to a PRD by number, name, or file.

When editing:

1. Read the PRD in `./docs/prds/` or the given path.
2. Stop if `status: completed`.
3. Preserve existing `prd_number`, name, status, and IDs.
4. If the document already has a Milestones section, treat it as a **legacy PRD**: preserve its milestones, IDs, checklists, and completion semantics in full. Do not add milestones or migrate the format without an explicit request.

## Granularity

One PRD covers one feature. Rules, expiry, rate limits, error handling, and other controls that only make the feature correct stay in the same document.

If self-contained parts share a broad outcome, return to routing and propose an Epic. If they are requests without a real unifying outcome, propose separate PRDs and wait for the user to select one. Never generate them all in sequence.

## Draft

1. Read [`prd-template.md`](prd-template.md).
2. Generate all applicable sections immediately.
3. Mark rules, edge cases, criteria, exclusions, and other inferences with `*(assumption — confirm or correct)*`.
4. Present the draft for targeted review.

### Features

- Each feature is a User Story with a stable ID `US01`, `US02`, etc.
- Format: “As a [persona], I want [action], so that [benefit].”
- Each US contains at least one Rule and one Edge case.
- Edge case: `[abnormal situation] → [expected behavior]`.
- Technical implementation details do not belong in the US.

### Acceptance criteria

- Each new criterion receives a stable ID `AC01`, `AC02`, etc.
- Functional criteria and feature-specific NFRs must be observable.
- A feature NFR records a threshold and business reason. Global NFRs belong in the TRD.
- Avoid “works well” or “good performance”; use a verifiable value or mark the assumption.
- Each `ACxx` checkbox is the canonical acceptance evidence in new PRDs.
- A new PRD may reach `completed` only when all `ACxx` are approved, but this skill does not promote status automatically.

### Business flow

Include a journey/process diagram only when rule branches are unclear in the USs and edge cases. Component, service, and data topology belongs in a technical artifact.

### Out of scope and decisions

- Out of scope is mandatory; mark inferences.
- The Decision Log contains product decisions and significant business assumptions.
- Flag a durable architectural decision for an ADR and only reference it in the PRD.

## Optional provenance

When the user explicitly supplies an originating Epic and capability, record:

```yaml
origin_epic: "E001"
origin_capability: "C01"
```

Omit the fields without an explicit origin. They indicate provenance, not dependency.

If the request cites only `E###/Cxx` without repeating necessary content, selectively read the referenced Epic's shared direction, boundary, and capability `Cxx`. This is explicitly requested context, not an automatic scan. Do not load sibling capabilities, read derived PRDs, or change the Epic. If the capability does not yet define a specifiable feature, ask one blocking question instead of inventing requirements.

## Dependencies between PRDs

Before final review:

1. List existing PRDs in the destination path.
2. Identify only direct dependencies: behavior, entity, interface, or rule from another PRD assumed by this feature.
3. Fill `depends_on` with the corresponding `prd_number` values.
4. Record the criterion for each dependency in the Decision Log.

Do not use `depends_on` for the originating Epic, related documents, or items merely in the same domain. Reassess dependencies if scope changes during refinement.

## Saving

### Creation

1. Find the highest `NNN` prefix in `./docs/prds/`; start at `001`.
2. Name the file `NNN-[kebab-case-name].md`.
3. Use `./docs/prds/` unless another path was given; create the directory if needed.
4. Fill `prd_number` and always save with `status: draft`.

### Editing

Overwrite the original file while preserving identifiers and status. New USs and criteria receive the next unused sequential ID. A legacy PRD retains its existing milestones.

After saving, stop. Do not offer to create another PRD automatically; only state that a new explicit cycle can handle another feature.
