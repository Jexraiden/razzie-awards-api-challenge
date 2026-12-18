---
name: brainstorm-for-systems
description: System brainstorm that ends with technical documentation ready — applies the `brainstorm` specification lens, maintains the glossary during the conversation, tracks technical decisions as candidate ADRs and, at the consolidation gate, records confirmed ADRs and generates the TRD through `write-trd`.
disable-model-invocation: true
---

# brainstorm-for-systems

A composition of three parts: `brainstorm` leads the conversation, `write-trd` writes ADRs and the TRD, and the glossary preserves domain vocabulary. The reason to compose them instead of only brainstorming: durable technical decisions and domain terms get lost in conversation if no one tracks them. But a decision recorded too early gets rewritten when the conversation changes direction — an ADR about storage written before knowing where the application runs creates rework. Therefore, decisions are **tracked** during the conversation and **recorded together at the gate**, once they are firm.

## How to compose

1. Invoke the `brainstorm` skill and follow it in full, with the overrides below.
2. Invoke the `write-trd` skill at the gate: Decision Mode for each confirmed ADR, Creation/Edit Mode for the TRD.

Both are required dependencies. Before starting, check that `brainstorm` and `write-trd` are available; if either is missing, say which one, explain how to install it, and stop — without them the composition cannot record ADRs or a TRD, and an improvised substitute would produce documents outside the format read by the rest of the workflow.

## Overrides to brainstorm

1. **Lens already confirmed.** The subject is a system: load the "development project specification" lens (`references/dev-spec.md` in the `brainstorm` skill directory) without asking for area confirmation.
2. **One writing exception during the conversation:** `docs/glossary.md`. ADRs, TRD, PRD, code, and all other files wait for the gate or an explicit request.
3. **Extended gate.** Consolidation (Phase 4) also records confirmed ADRs and generates the TRD — see `references/phase-4-gate.md`.

## Opening

The opening request is often short and ambiguous ("define the initial project structure") and can mean very different things — a skeleton with one page, or a foundation with authentication and an ORM. Responding to the wrong interpretation with a heavy turn makes the user restart the session.

1. **Intent before bulk reading.** Ask one short question about the cycle's goal (what must exist when it ends) before scanning TRDs, ADRs, and code. Targeted reading to frame the question is fine.
2. **Lean first turn:** the intent question and at most 3 questions. Phase 1 inferences from `brainstorm` come after the answers, when the right interpretation is known.
3. **Environment and packaging early.** When the technical lens applies, ask where the application runs in production and how it is packaged (container, development and production Compose, migrations) in the first batch of technical questions: these answers most affect storage, deployment, and structure decisions, and discovering them later reopens the decision.

## During the conversation

### Candidate ADRs

When a technical decision is **Decided** by the user, has a discarded alternative recorded, and passes the criteria in `references/adr-criteria.md`, add it to the consolidation's candidate ADR list — without a file yet. Announce it in one line: `Candidate ADR: <title>`. If the conversation reverses the decision, remove it from the list; nothing was recorded, so nothing needs undoing.

A decision mentioning a library or service version (framework, ORM, authentication provider) must have its version **Verified** against the registry (`npm view <package> version`, PyPI, releases page), with the check date, before becoming a candidate. A version recalled from model memory can be confidently wrong, and the error would appear only during implementation.

### Glossary

When a domain term is settled — the user chooses a name among synonyms or defines a concept belonging to this project — update `docs/glossary.md` immediately instead of saving it for later. Create the file only when the first term appears.

Format:

```markdown
**Term**:
What the term means, in one or two sentences.
_Avoid_: synonym, another synonym
```

Include only domain vocabulary; exclude generic programming concepts. When the user uses a term that conflicts with the glossary, point it out immediately ("the glossary calls this X — is it the same concept?"). Terms are cheap to change: edit directly, without an intermediate status.

### Shell commands

The user's shell is often zsh, where a word beginning with `=` is expanded as a command (`echo ====` fails with `==== not found` and stops the entire line). To separate outputs in a compound command, use quoted `echo '---'`.

## Gate (Phase 4)

Read `references/phase-4-gate.md` when reaching consolidation.

## Exit: document and next phase

At the end of the gate, offer to save the brainstorm document (`docs/brainstorm-{slug}.md`, Phase 5 of `brainstorm`) and suggest `write-prd` in a **new session**, using that document as the source. The document links to the ADRs and TRD instead of repeating their content — it preserves the reasoning; the ADRs and TRD preserve the decision. With it, specification can begin without carrying the whole conversation as context while retaining the reasons behind the rules.
