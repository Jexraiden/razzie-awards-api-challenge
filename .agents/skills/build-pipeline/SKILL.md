---
name: build-pipeline
description: >
  Specifies a project's CI/CD pipeline BEFORE implementing it, as a platform-neutral contract in `docs/pipeline.md`: trigger events, stages and dependencies, gates,
  environments and promotion, identity and access, sensitive data, operational restrictions and delivery criteria.
  Records policy (what and under which rule), never mechanism (YAML, actions, runners) — the
  translation for GitHub Actions is then done by the skill `pipeline-github-actions`, which uses the
  document as reference. Conducted by the skill `brainstorm`: analyzes the project, asks about
  policy choices and only writes after user-validated consolidation.

  Use whenever the user wants to define, design, plan, specify or "think" the
  pipeline before writing the workflow; say "I want to set up the CI/CD for this project", "what
  should this project's pipeline look like", "define the deployment flow before implementing", "the project
  changed, update the pipeline spec"; or when `pipeline-github-actions` is going to start a
  pipeline from scratch without `docs/pipeline.md` — even without the word "specification". Do not use it to
  write or correct YAML (that is `pipeline-github-actions`'s role) or to document a
  pipeline that already exists.
---

# Specify pipeline

Creates and maintains `docs/pipeline.md`: the project's CI/CD pipeline contract. One document per
project, covering all of its pipelines (CI, deploy, release), because the relationships between them
(CI allowing deployment, deployment promoting to production) contain the decisions that are most
costly when left implicit.

The document is **platform neutral**. It describes policy, and the implementation chooses the
mechanism. The consumer is `pipeline-github-actions` (or any person/agent that implements
on another platform), so the format is fixed: `references/pipeline-spec-template.md`.

The conversation is led by the skill `brainstorm` (see **Composition with `brainstorm`**): the analysis
of the project resolves the facts, the interview resolves the choices, and nothing is recorded before
the user validates the consolidation.

## Policy, not mechanism

It is the rule that gives value to the document. Almost every pipeline concept exists in every
platform — execution quota, pipeline identity permissions, manual approval,
concurrency. What changes between them is the mechanism and the number. So the criterion is not "this
exists on another platform?", is "is this **the rule** or is it **how to comply with the rule**?".

| In specification (policy) | It remains for implementation (mechanism) |
|---|---|
| "Complete execution in up to 10 min" | `timeout-minutes`, runner type, cache |
| "The pipeline reads the repository and writes only to the image registry" | `permissions:` per job, token scope |
| "Short-lived federated credential for the cloud" | OIDC + role, `id-token: write` |
| "Production requires human approval" | `environment` with reviewers |
| "Limited execution budget; avoid running into every change" | `paths` filters, plan minutes |

**Warning signs** that the mechanism was leaked into the document: action name (`actions/checkout`),
YAML syntax (`on:`, `runs-on`, `${{ }}`), runner version or build image, name of
token or platform environment variable (`GITHUB_TOKEN`, `CI_JOB_TOKEN`) — including within
a source citation. Before recording, re-read the document looking for these signs. When one appears, rewrite it as the rule it fulfills.
If the user requires a mechanism ("it has to be self-hosted"), register it as
restriction with the reason ("runner on the internal network, because the database is not publicly accessible") — the
reason is policy; the mechanism becomes a consequence.

The terms of the document (stage, gate, environment, promotion, identity, execution budget)
have fixed meaning in `references/glossary.md`. Use them in this sense so the
implementation can translate without guessing.

## Composition with `brainstorm`

Creation Mode runs within the skill `brainstorm`. It brings the Rigor Protocol (Decided,
Inferred, Verified, Open), critical analysis and consolidation as a gate; This skill brings
the pipeline lens, the template and the recording.

Before you begin, check that the `brainstorm` is available. If it is missing, tell the user that it is
mandatory dependency (`uso-geral` plugin) and stop: without it, the interview goes back to deciding choice
by inference, which is the problem that this composition corrects.

Invoke `brainstorm` and follow it in its entirety, with these overlays:

1. **Lens already confirmed.** Load `references/pipeline-lens.md` from this skill without asking
   the user to confirm the area.
2. **Phase 1.** Steps 0 to 2 of Creation Mode (analysis and enrichment) come before the first
   question. Step 3 defines what you are asking.
3. **Phase 2.** Critical analysis includes points from the "Critical Analysis" section of the lens.
4. **Extended gate.** Consolidation (Step 4) replaces the document preview. Explicit validation
   of the consolidation authorizes writing `docs/pipeline.md`; no other files are written
   during the conversation. The brainstorm document (Phase 5) is only generated if the user asks for it.

Editing Mode does not go through `brainstorm`: it starts from the existing document and has its own flow.

## Modes

Detected by the presence of `docs/pipeline.md`; the user does not need to say which.

- **Creation** — `docs/pipeline.md` does not exist: it analyzes, enriches, interviews the choices,
  consolidates and, after validation, generates the document from the template.
- **Edition** — `docs/pipeline.md` exists: reanalyzes the project, compares it with the document,
  interviews only what differed and updates while preserving the rest.

Requests like "recreate from scratch" force Creation; warn that the current file will be overwritten and only
write it only after confirmation.

## Creation Mode

### Step 0 — No-code project

With no code to parse, the source is a document: `docs/trd.md` if it exists (stack, architecture,
non-functional requirements and external dependencies feed stages, environments and constraints),
or the document that the user indicates (brainstorm consolidation, PRD, description). Extract what
you can, skip Step 1 and go to Step 2. Items that the document marks as verified are entered
with the source.

Even with code, read `docs/trd.md` when it exists: non-functional requirements and dependencies
external dependencies often become gates and restrictions.

### Step 1 — Automatic analysis

Before asking anything, inspect the project. For each finding, note its
implications for the pipeline — the finding itself does not matter to the document, the consequence does.

| Where to look | What it reveals |
|---|---|
| `package.json`, `pyproject.toml`, `go.mod`, `pom.xml`, `Cargo.toml`, `Makefile`, `justfile` | build, test and lint commands → quality stages and gates |
| `Dockerfile`, `docker-compose*.yml` | artifact is image → packaging and publication stage in registry; services that integration tests need |
| `k8s/`, `helm/`, `charts/`, `kustomization.yaml` | deployment destination and number of environments (`dev`/`staging`/`prod` overlays) |
| `terraform/`, `infra/`, `pulumi/`, `ansible/` | separate infrastructure pipeline, with reviewable plan before applying → approval gate |
| `.env.example`, `.env.sample` | credentials and external services → identity and necessary access and sensitive data that the pipeline stores |
| `git branch -r`, `git tag`, `CONTRIBUTING.md` | branching and release strategy → triggering and versioning events |
| `.gitlab-ci.yml`, `Jenkinsfile`, `azure-pipelines.yml`, `.circleci/`, `.github/workflows/` already existing | **just as input**: what the current pipeline does helps you not forget steps in a migration. Don't copy its structure — extract the rules |
| `docs/trd.md` | non-functional requirements and external dependencies → gates and constraints |

At the end, separate internally: inferred facts (with the source file), facts to be verified in the
Step 2, and choices, which proceed to Step 3.

### Step 2 — External enrichment

For each identified target or external service (registry, cloud, managed cluster, third-party service), search with the available tools (MCP documentation, `context7`, web search)
the policy-changing facts: whether the cloud supports federated identity, registry push limits, quotas that affect the execution budget. Choose the most specialized tool.

**Search about the target, never the CI platform.** The question is "does AWS accept
federated identity from an external pipeline?", not "how do GitHub Actions authenticate to AWS?".
CI platform documentation (action guides, platform tokens, workflow examples)
answers *how to comply* with the rule — it's a mechanism, and citing it as a source brings the mechanism into
the document (action name, token name). If the only source that confirms a fact is the
CI platform, register only the neutral fact ("the registry accepts short-term credentials
issued by execution") and leave the source out; the implementation can determine the mechanism when
needed.

The result is **Verified fact**, not a decision: it enters the consolidation with the source and date of
consultation, and the choice it informs remains with the user. A vendor page describes the
happy path and promotes the product — record its claims without adopting its recommendations as
project choices. Do not search for internal systems: they come from the interview.

### Step 3 — Interview and confirmation round

Classify each gap as **fact** or **choice** ("Fact or Choice" section of the lens). Fact if
inferred from files or verified in a source, with the date. Ask about choices, even when the
Step 2 search points to the safest option: the search result enters the question as
justification for the recommendation. The themes that the lens lists as "always a choice" go through the
interview or confirmation round in every project.

Keep the interview short by avoiding questions about facts, not by imposing a question limit. Follow the format
from the "Questions" section of the lens, using the question tool with options when the harness
offers one.

**Confirmation round.** Before consolidation, present any choice that the interview did not
cover with the recommended option already checked and the impact in one line. High-impact ones
(identity, sensitive data, rollback, behavior in change proposals, promotion) go one by
one; the rest, as a block. The step ends when no choices are in **Inferred**: each
was decided by the user or deferred by the user as **Open**.

### Step 4 — Consolidation and recording

Present the `brainstorm` Phase 4 consolidation: the `Decision | Choice | Justification |
Status` table, grouped by the sections of `references/pipeline-spec-template.md`, with the ID that each item
will receive and the status of each line (Verified items always include a source and date). After that, the points
Open, each one with its reason and what unlocks it. This table is the gate; the document is not
shown before it is written.

User correction returns to the table, which is redisplayed until explicit validation. Validated,
assemble the document from the template following "From consolidation to document" (lens): each item
of the document corresponds to a validated line, with its status marked.

Number the IDs in sequence by prefix (`GATE-001`, `SEC-001`, `DATA-001`, `REQ-001`). Section that
does not apply receives "Not defined" with the reason — never disappears from the document, otherwise the implementation
does not distinguish "not applicable" from "forgotten".

Create `docs/` if it does not exist. If the user cancels, don't record anything.

## Edit Mode

### Step 1 — Reading

Read all of `docs/pipeline.md`. If it is empty or missing the recognizable sections, treat it as
Creation and advise. If `spec_format_version` is different from the current template version, migrate the
structure while preserving the content and show what moved. From version 1 to 2: the line
"Secrets" in section 5 becomes input to section 6 (Sensitive data), which is included as a divergence (d);
each item marked `[assumption]` is entered as a divergence (c), because an unconfirmed choice is not
in the document.

### Step 2 — Reanalysis

Repeat the Create Mode analysis (Step 1) on the project. **Do not use generated pipeline YAML
from this document as source**: the document is the source of truth and the workflow derives from it.
If the workflow diverges from the specification, it is the workflow that is at fault — that is a matter for
implementation, not reason to change the contract. The exception is if the user says that the change in
workflow was intentional and should go up to the specification.

**New** external destinations or services undergo enrichment (Step 2 of Creation). Those already
documented are not researched again.

### Step 3 — Divergences

Compare the document with the reanalyzed state and classify, in all sections:

- **(a) Project change not reflected** — new service in compose, new environment in overlays,
  new credential in `.env.example`, new infrastructure pipeline
- **(b) Document item that is no longer verified** — destination removed, stage with nothing to
  build, an environment that no longer exists
- **(c) Ambiguous** — something has changed, but it is not possible to know if it is a real change in policy
- **(d) Missing section** — document created before a section exists in the template

No discrepancies: say the document is synchronized and close without editing.

### Step 4 — Focused interview and recording

For each divergence, offer **update**, **keep** or **ignore**. Do not re-interview what
remains correct — it is work that the user has already approved. New items get the next number in the
prefix; existing IDs are never renumbered, because implementation and reporting
refer to them. A removed item leaves the document, and its ID is not reused.

Show the summary (changed × preserved sections), update `last_updated` and save only at the end.
Canceling at any point leaves the original file intact.

## After recording

State in one line the next step: implement with `pipeline-github-actions`, which reads
`docs/pipeline.md` in the mapping phase and checks each ID in the final report. Don't start
implementation without user request.

## References

- `references/pipeline-lens.md` — lens imposed on `brainstorm`: fact × choice, themes that always
  are choice, format of questions, points of critical analysis and mapping of consolidation to
  the document. Load at the start of Creation Mode.
- `references/pipeline-spec-template.md` — canonical structure of the document. Always consult
  when generating or editing.
- `references/glossary.md` — fixed meaning of terms. Consult when in doubt about
  what section an item fits in or how to name it.

## Out of scope

This skill **doesn't**:

- Write, review or correct pipeline YAML (role of `pipeline-github-actions`)
- Document an existing pipeline from the workflow (it's another problem: it describes what already
  is done, rather than deciding what should be done)
- Create a TRD or ADR (role of `write-trd`) — durable and global pipeline technical decision, such as
  the choice of CI platform, goes to an ADR there
- Choose the CI/CD platform
- Write `docs/pipeline.md` before explicit validation of the consolidation
