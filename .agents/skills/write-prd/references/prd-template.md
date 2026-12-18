# PRD Template

Standard structure for a feature PRD. The document covers behavior, business rules, and the feature-specific reason. Technical implementation and global constraints belong in the TRD, ADRs, and PLAN/TASKS.

## Boundary

| Content | Where it belongs |
|---|---|
| Behavior, rules, edge cases, and product shape | PRD |
| Specific threshold with a business reason | PRD (§5a) |
| Feature success metric | PRD (§5b) |
| Stack, data model, and technical mechanism | PLAN/TRD |
| Durable architectural decision | ADR |
| Global NFR | TRD |
| Implementation decomposition and order | PLAN/TASKS |

## Control

- `draft` — being created or reviewed.
- `ready` — approved for planning.
- `in-progress` — active execution.
- `completed` — all `ACxx` criteria approved; immutable document.
- `depends_on` lists only PRDs on which this feature directly depends.
- `origin_epic` and `origin_capability` are optional provenance, never dependencies.

```markdown
---
artifact_type: prd
prd_number: "NNN"
status: draft | ready | in-progress | completed
priority: low | medium | high | critical
created: YYYY-MM-DD
issue: "#number (optional)"
depends_on: []
references: []
# Include the following two fields only when the origin is explicit:
# origin_epic: "E001"
# origin_capability: "C01"
---

# PRD NNN: [Descriptive feature title]

## 1. Context

- **Product/area:** [where the feature fits]
- **Current state:** [what is possible today]
- **Problem:** [pain point, affected audience, and impact]

[Technical context belongs in the TRD; only a reference belongs here when relevant.]

## 2. Proposed solution

### Product vision

- [behavior and value, not technical mechanism]

### Product decisions

1. [decision with justification]

### Out of scope

- [exclusion and reason]

## 3. Features

### US01: [Title]

As a [persona], I want [action], so that [benefit].

**Rules:**
- [business rule or behavior]

**Edge cases:**
- [abnormal situation] → [expected behavior]

[Repeat for each feature. IDs are stable; technical details belong in the PLAN.]

## 4. Business flow

[Include a journey or process diagram only when business decisions and branches are unclear from the text. Omit this section when unnecessary.]

```text
Request
   │
   ▼
Rule satisfied?
   ├── yes ──▶ Expected outcome
   └── no ──▶ Business handling
```

## 5. Acceptance criteria

### 5a. Feature criteria

- [ ] **AC01 — [observable criterion or specific threshold]**
  - **Business reason:** [why it matters, or —]
  - **How to verify:** [external verification]

[`ACxx` IDs are stable. Check an item only after approval. All must be checked for `status: completed`.]

### 5b. Success metrics

| Metric | Baseline (source) | Target | Deadline | Minimum acceptable | Owner |
|---|---|---|---|---|---|
| [name] | [value and source, or To be gathered] | [target] | [date/period] | [threshold] | [role/person] |

## 6. Risks and dependencies

| Risk | Impact | Mitigation | Status |
|---|---|---|---|
| [business, product, or adoption risk] | High/Medium/Low | [mitigation] | Pending/Monitoring/Mitigated |

**Dependencies:**

| Dependency | Type | Status | Impact if blocked |
|---|---|---|---|
| [PRD, team, or product decision] | Internal/External | [status] | [affected criteria] |

[A global technical dependency belongs in the TRD.]

## 7. References

- [Resource](link) — [relevance]

## 8. Decision log

- **YYYY-MM-DD:** [product decision]. Reason: [justification].

```txt

## Compatibility with legacy PRDs

An existing PRD containing `## 6. Milestones` remains in the previous format. When editing it, preserve the section, IDs, checklists, approvers, and historical completion rule; do not apply this template's renumbering retroactively without an explicit migration request.

```
