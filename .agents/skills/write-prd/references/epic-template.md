# Epic Template

Canonical structure for the high-level vision that coordinates research and planning without anticipating PRDs. The document describes outcomes and candidate capabilities; detailed feature behavior belongs in later PRDs.

```markdown
---
artifact_type: epic
epic_number: "E###"
status: exploring | planned | in-progress | completed
priority: low | medium | high | critical
created: YYYY-MM-DD
references: []
---

# Epic E###: [Outcome or direction]

## 1. Direction

[What broad change is intended, and why it matters.]

## 2. Problem and audience

- **Current situation:** [what happens today]
- **Affected audience:** [who experiences the problem]
- **Impact:** [cost, limitation, or opportunity]

## 3. Evidence

| Evidence | Source | Consulted on | Implication |
|---|---|---|---|
| [fact, signal, or known absence] | [link, document, or origin] | [YYYY-MM-DD or —] | [what changes in the direction] |

[Do not invent evidence. Mark an assumption; put a relevant gap in Open Questions.]

## 4. Outcomes and success

### Expected outcome

[What should be true when the Epic produces value.]

### Metrics

| Metric | Baseline (source) | Target | Deadline | Minimum acceptable | Owner |
|---|---|---|---|---|---|
| [name] | [value and source, or To be gathered] | [target] | [date/period] | [threshold] | [role/person] |

## 5. Boundary

### In scope

- [outcome or capability considered]

### Out of scope

- [exclusion and reason]

## 6. Candidate capabilities

| ID | Capability | Expected value | Clarity | Next step |
|---|---|---|---|---|
| C01 | [capability, not detailed solution] | [contribution to outcome] | clear \| research \| spike \| design \| decision \| open | [action matching the clarity] |

[A candidate capability is not a PRD. Do not write User Stories, rules, edge cases, or feature acceptance criteria in this section.]

## 7. Outcome milestones

### M01: [Observable outcome]

- [ ] **Achieved**
- **Outcome:** [what becomes true]
- **Evidence:** [how achievement will be observed]
- **Related capabilities:** C01, C02

[Repeat only for relevant outcomes. Do not use technical phases, sprints, documents, or PRDs as milestones.]

## 8. Sequencing

| Before | After | Reason |
|---|---|---|
| [capability or decision] | [capability or outcome] | [product or learning dependency] |

[Record only known relationships. Do not break down into tasks or impose technical order.]

## 9. Decisions

| Date | Decision | Justification | Status |
|---|---|---|---|
| YYYY-MM-DD | [product or direction decision] | [why] | decided \| assumption |

## 10. Open questions

| ID | Type | Question | What it unblocks |
|---|---|---|---|
| Q01 | research \| spike \| design \| decision | [question] | [affected capability, milestone, or transition] |

## 11. References

- [Resource](link) — [relevance]
```
