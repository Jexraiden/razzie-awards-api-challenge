# Lens: pipeline specification

Lens that `build-pipeline` applies to `brainstorm` in Creation Mode. It defines what to examine,
when an item is a question and when it is an inference, and what critical analysis (Phase 2) looks for. The
`brainstorm` rigor protocol continues to apply to each item.

## Fact or choice

Each gap is one of two types, and the type decides what to do with it:

| Type | What is | What to do | Examples |
|---|---|---|---|
| **Fact** | Has a correct answer, found in the project or in an external source | Infer (**Inferred**, with source file) or query (**Verified**, with source and date) | application port, manifests namespace, whether the registry supports federated identity, default validity of a provider credential |
| **Choice** | More than one answer is valid and the consequence is operational or security | Ask | what rollback looks like, what happens with simultaneous executions, whether the credential is federated or static |

Search informs the choice and never replaces it. "The provider accepts short-lived credentials"
is a **Verified** fact; "the pipeline uses short-lived credentials" is the user's choice, even
when the search makes it a safer option. Choice without user response goes to the round of
confirmation, with the recommended option marked.

## Topics that are always a choice

These themes are asked or confirmed in every project, because no file decides them and
each changes the shape of the pipeline or its attack surface:

1. **Environments and promotion**: how many, in what order, where there is human approval.
2. **Triggering Events**: What triggers each pipeline and how the artifact version is named.
3. **Behavior in change proposal**: what runs and what never runs (publish, deploy,
   read secret) in an execution coming from PR.
4. **Gates**: what blocks progress. A gate whose tool does not exist in the project remains
   **Open**, with the choice of tool unlocked upon implementation.
5. **Identity**: federated or static credential for each destination, with the fact verified
   about what the destination accepts.
6. **Sensitive data**: for each piece of data that the pipeline stores, who can read it, who provides the
   value and how it is renewed.
7. **Rollback**: how to go back to the previous version and who triggers it.
8. **Concurrency**: does a new execution cancel the previous one? Can a deployment in progress be cancelled?
9. **Time and budget constraints**: maximum time and execution savings rule.
10. **Delivery criterion**: what, verified outside the CI platform, proves delivery, including
    checking after deploying.

Theme that the project makes inapplicable (without deployment, there is no rollback) is entered as "Not defined" with the
reason, and the reason appears in the consolidation.

## Questions

- One question per topic. Time, budget and concurrency are three questions, not one.
- The recommended option comes first, with the impact of each option in one row.
- In multiple choice, the options are combined with each other. An option like "only X, nothing else" becomes
  yes or no question.
- Trade-off that the user may not be aware of (federated × static, automatic promotion ×
  approval) receives one or two lines of explanation before the options.

## Critical analysis (Phase 2)

In addition to the general review of the `brainstorm`, look at the choices made:

- **Gateless promotion**: version arriving in an environment that serves users without any blockage
  before.
- **Secret accessible to a PR**: sensitive data readable by an execution from a change proposal
  or fork.
- **Privilege beyond delivery**: identity with more access than the stage requires (admin credentials to apply manifests to a namespace).
- **Credential that expires without owner**: sensitive data with validity and no defined renewal; the
  pipeline breaks silently when it times out.
- **Rollback never exercised**: way back that only exists on paper.
- **Delivery criterion within the platform**: "the job was green" instead of a fact
  verifiable outside of it.

## From consolidation to document

The consolidation is grouped by `pipeline-spec-template.md` sections, and each line already has the ID
you will receive (`GATE-`, `SEC-`, `DATA-`, `REQ-`). Thus, the validated table becomes the document
without reinterpretation: each document item corresponds to a validated line.

Consolidation status → marking in the document:

| Status | Document marker |
|---|---|
| Decided (answer in the interview or confirmation in the round, including the recommended standard) | `[user]` |
| Inferred (just fact; choice never ends in this state) | `[project]` |
| Verified | `[search: source, YYYY-MM-DD]` |
| Open | item in the Pending Items section, with the reason and what it unlocks |
