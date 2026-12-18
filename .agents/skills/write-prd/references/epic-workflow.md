# Epic Workflow

Read this reference only after `SKILL.md` selects **Epic**. This workflow creates, edits, analyzes, or proposes the decomposition of a high-level Epic. It never creates PRDs.

## Role of the Epic

An Epic preserves the direction of a broad outcome while research and planning may still change its decomposition. It records the problem, evidence, outcomes, candidate capabilities, outcome milestones, and uncertainties. A candidate capability is not a commitment to become a PRD: it may disappear, merge with another, or later produce several PRDs.

## Operation

Identify an operation before continuing:

- **Create** — the user describes a new Epic or does not reference an existing file.
- **Edit** — the user points to an Epic by number, name, or file.
- **Analyze** — the user wants criticism, reading, or assessment; do not write files.
- **Decompose** — the user asks for possible PRDs or a breakdown of the Epic; respond in the conversation and change no file.

### Editing and status

Read the referenced Epic in `./docs/epics/` or the given path. Preserve `epic_number`, filename, and existing `Cxx` and `Mxx` IDs.

Valid states:

```text
exploring → planned → in-progress → completed
```

- Creation always starts at `exploring`.
- Every transition requires an explicit user request; never derive status from text completeness.
- Transitions follow the order above and do not skip stages.
- `completed` is immutable. A later direction or outcome opens another Epic and references the previous one.

## Creation and editing

1. Read [`epic-template.md`](epic-template.md).
2. Inspect `./docs/epics/`, supplied references, and relevant project context.
3. Generate the complete document at the available decision level. Mark inferences `*(assumption — confirm or correct)*` and keep conscious gaps in Open Questions.
4. Do not turn candidate capabilities into User Stories, rules, edge cases, or tasks.
5. Present the draft and refine only the Epic.
6. After approval, save and stop. Explicitly state that no PRD was created.

### Numbering and filename

- List `./docs/epics/` and find the highest `E###` prefix.
- The first Epic is `E001`; subsequent Epics increment the numeric part.
- Name: `E###-[kebab-case-name].md`.
- Default location: `./docs/epics/`; respect another given path.
- Create the directory if needed.

### Stable IDs

- Capabilities use `C01`, `C02`, etc.
- Milestones use `M01`, `M02`, etc.
- During editing, existing IDs are never renumbered. New items receive the next unused number.

## Research and planning

The `exploring` state allows incomplete evidence, alternatives, and open questions. Do not fabricate evidence to fill the section. Record source and date for consulted external facts; unverified information remains an assumption or question.

A `planned` Epic must have, at minimum:

- a clear problem and affected audience;
- a defined outcome and boundary;
- defined metrics or assessment method;
- candidate capabilities with explicit clarity;
- milestones stated as observable outcomes;
- blocking questions resolved or consciously assumed by the user.

The user decides and requests the transition. The skill assesses these items and identifies omissions but does not promote status on its own.

## Outcome milestones

An Epic milestone describes an observable change in outcome, not a technical phase, sprint, or document completion. Each `Mxx` contains:

- an outcome that becomes true;
- evidence showing it has been reached;
- related candidate capabilities by `Cxx`;
- an achievement checkbox, updated only at the user's request.

Milestones do not have to reference PRDs. An Epic can be created and planned before any PRD exists.

## Capability clarity

Use one of these values:

- `clear` — ready to be considered for a later specification;
- `research` — evidence or understanding of the problem is missing;
- `spike` — a feasibility question can only be answered through experimentation;
- `design` — the experience must be designed before specification;
- `decision` — a product trade-off remains unresolved;
- `open` — low clarity, with no next step defined yet.

`clear` does not mean “PRD created” or authorize creating one.

## Decomposition without writing

When the user requests decomposition:

1. Read the complete Epic and only the necessary references.
2. Present a `Capability | Possible artifact | Clarity | Next step` table.
3. Explain grouping, boundaries, and uncertainties without assigning PRD numbers.
4. Do not alter the Epic, create a separate map, or write to `docs/prds/`.
5. Finish by stating that the proposal created no artifacts.

## Later relationship with PRDs

The Epic does not maintain a required list or backlink of PRDs. A PRD created in another run may record `origin_epic` and `origin_capability` as optional provenance. This provenance is not `depends_on`, does not couple statuses, and does not authorize updating the Epic.
