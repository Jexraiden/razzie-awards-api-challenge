---
name: write-trd
description: >
  Creates and maintains the TRD (Technical Requirements Document) in `docs/trd.md` — project
  stack, architecture, nonfunctional requirements, external dependencies, conventions, and global
  decisions. Also creates ADRs (Architecture Decision Records) in Decision Mode: records a technical
  decision in `docs/adrs/` and updates the Global Decisions section. The TRD is the technical context
  consulted by the SDD workflow skills (`sdd-especificar` onward).

  Use when creating a TRD, documenting the stack, recording architectural conventions, starting a
  new project without a TRD, when the stack changes, or when `sdd-especificar` asks for technical
  context because `docs/trd.md` is missing — even if the user does not say "TRD". Use Decision Mode
  when the user wants to "record a decision," "create an ADR," or says "we decided to use/switch
  from X to Y" — a technical or architectural decision, distinct from a product decision (which
  belongs in the PRD).
---

# Write TRD

Creates and maintains the TRD (Technical Requirements Document) in `docs/trd.md`. The TRD is the project's global technical document: a single, maintained document consulted by the SDD workflow skills. It covers what is global and stable — stack, architecture, nonfunctional requirements, external dependencies, conventions, and decisions. Requirements for a specific feature belong in the PRD; details of an individual decision belong in ADRs.

The skill analyzes the project automatically, enriches its findings through external research, and interviews the user only about what remains open — the goal is to minimize friction and maximize what can be deduced without asking.

## Input

The user can invoke this skill:

- Without arguments: the skill detects the mode automatically based on whether `docs/trd.md` exists
- "update," "edit," "the TRD changed," "the stack changed": confirms Edit Mode
- "create," "new TRD": confirms Creation Mode

## Modes

**Creation vs. Edit** is detected automatically based on whether `docs/trd.md` exists — the user need not specify it. **Decision Mode** is triggered by explicit intent (record a decision / create an ADR) and overrides automatic detection.

- **Creation** — `docs/trd.md` does not exist: analyzes the project, enriches findings with external research, conducts a short interview only for gaps, and generates the TRD with 6 sections from `references/template-trd.md`.
- **Edit** — `docs/trd.md` exists: reanalyzes the project, compares it with the current TRD, conducts an interview focused only on divergences, and updates it while preserving what is correct.
- **Decision** — records a technical decision as an ADR in `docs/adrs/NNN-slug.md` (immutable after `accepted`) and updates the TRD's "Global Decisions" section. Triggered by an explicit request ("record the decision to…", "create an ADR"); independent of whether the TRD exists.

## Execution flow

### Creation Mode

Runs when `docs/trd.md` does not exist. The goal is a complete TRD with minimal friction: most content should come from automatic analysis and enrichment; the interview covers only real gaps.

#### Step 0 — Project without code (from a source document)

When the project has no code yet — typically just after a system brainstorm (`brainstorm-for-systems`) — there are no files to analyze. The **source document** (the brainstorm consolidation or another document identified by the user) is the source: extract Stack, Architecture, Nonfunctional Requirements, and External Dependencies from it, skip Step 1, apply external enrichment (Step 2) to the dependencies mentioned, and interview only about gaps. Items the document marks as Verified include the source and the date checked.

#### Step 1 — Automatic project analysis

Before asking anything, inspect these files and patterns. The more that can be inferred here, the shorter the interview — and a short interview is a sign that the skill is working well.

**Stack:**

- `package.json` / lockfiles → language, runtime, main dependencies, framework, test tools
- `tsconfig.json` → TypeScript configuration, module system, target
- `pyproject.toml` / `requirements.txt` / `setup.py` → Python stack
- `go.mod` → Go stack
- `Cargo.toml` → Rust stack
- `Makefile`, `justfile` → build and test commands

**Conventions:**

- `.eslintrc*`, `.prettierrc*`, `ruff.toml`, `clippy.toml` → linting and formatting
- `jest.config.*`, `vitest.config.*`, `pytest.ini` → test framework and configuration
- Test scripts in `package.json` → test command

**Architecture:**

- Directory structure (2 levels) → architectural pattern and organization
- 1–2 representative source files → naming conventions and error handling

**External Dependencies (partial inference):**

- `package.json` / lockfiles → known third-party SDKs (e.g., `stripe`, `@sendgrid/mail`, `firebase-admin`) indicating external integrations; do not list all libraries — only those imposing a contract, rate limit, or relevant architectural behavior
- `.env.example` / `.env.sample` → variables referencing external API URLs or keys (e.g., `STRIPE_SECRET_KEY`, `REDIS_URL`, `AUTH0_DOMAIN`) reveal less obvious dependencies
- `docker-compose.yml` / `docker-compose.yaml` → declared services (e.g., Redis, Postgres, RabbitMQ) the project depends on in development
- `terraform/`, `infra/`, `k8s/` → infrastructure resources revealing cloud dependencies

**Nonfunctional Requirements (limited inference):**

- Infrastructure configuration files may reveal constraints (e.g., memory limits in `docker-compose`, timeouts in proxy/gateway configuration)
- In general, NFRs rarely live in files — they are priority interview candidates

After analysis, internally map what was inferred with confidence against what remains uncertain. Uncertainties feed Steps 2 and 3.

#### Step 2 — Enrichment through external research

For each external dependency identified in Step 1, actively look up relevant public constraints before asking the user — asking about something already answered by documentation adds needless friction.

**How to search:**

Use any available MCP or tool that can access documentation or make relevant queries — `WebSearch`, language/framework documentation MCPs, service-specific MCPs (e.g., `context7` for libraries), or any other available in the session. The criterion is whether the tool can return reliable technical information about the service.

- Prioritize services with public, stable documentation: rate limits, SLAs, default behavior, timeouts, connection limits, quotas
- Do not search for **internal** project systems — that information comes exclusively from interviewing the user
- If several tools are available for the same service, prefer the more specialized one (e.g., service MCP over generic WebSearch)

**How to record:**

- Note the result internally with the source (e.g., `[WebSearch]`, `[context7]`, `[MCP stripe]`)
- Treat the result as a **prefilled suggestion**, never a confirmed fact — the user validates it in the preview before it is saved
- If the search has no reliable result or documentation is ambiguous, classify it as a gap and include it in the interview as usual

**Examples of constraints to research:**

| Detected service | What to research |
| --- | --- |
| Stripe / `@stripe/stripe-js` | Rate limit per endpoint, idempotency behavior |
| Redis / `ioredis` | Default maximum connections, maximum TTL, behavior when memory is full |
| SendGrid / `@sendgrid/mail` | Sending rate limit, bounce limits |
| Auth0 / `auth0` | Authentication rate limit, default token expiry |
| AWS S3 / `@aws-sdk/client-s3` | Object size limits, request rate limit |
| Firebase / `firebase-admin` | Firestore read/write limits, quotas |

#### Step 3 — Short interview for gaps

Interview only about what could not be inferred or enriched through external research. The limit is **≤5 questions** (PRD target; acceptable maximum: 8). Why this limit? If more questions are needed, the problem lies in the analysis and enrichment, not with the user — the interview should supplement the process, not be its main path.

Dependencies already enriched in Step 2 **do not generate questions** — they appear only in the preview as suggestions for confirmation. Ask about an external dependency only if the research did not produce a reliable result.

Group up to 2 related questions per message to reduce back-and-forth. Priority:

1. Stack gaps (if language or runtime is unclear)
2. Architectural pattern (if the directory structure did not reveal it)
3. Test command (if absent from scripts or configuration)
4. Conventions (if linting/formatting configuration is absent)
5. Main nonfunctional requirements (if infrastructure files provide no clues): ask about expected performance, SLA, and security constraints in one grouped question — NFRs are rarely inferable and strongly affect plans
6. Less obvious external dependencies (if `.env.example` or lockfile did not reveal them, and external research did not cover them): ask which third-party APIs or internal services the project consumes and whether rate limits or contracts must be respected
7. ADR location (if `docs/adrs/` does not exist and the user may have another path)

Priorities 5 and 6 may be grouped into one message when both are missing, maintaining the limit of ≤5 message exchanges.

#### Step 4 — ADR scan (US03)

Scan `docs/adrs/` for existing ADRs. For each file found, extract:

- **Title**: from H1 or the filename
- **Date**: from frontmatter or the filename prefix
- **Status**: from the frontmatter `status` field or a keyword in the body (`accepted` / `obsolete`)
- **Link**: path relative to `docs/trd.md`

ADRs with `obsolete` status are listed with visual strikethrough `~~title~~` — never removed. Do not inline ADR content: ADRs may be long and change independently of the TRD.

If `docs/adrs/` does not exist, use `*(no decisions recorded yet)*` in the section. If the user gave another path, scan that path.

#### Step 5 — Preview and save

Generate the 6 sections using `references/template-trd.md` as the canonical structure. Before saving, show the user a preview of each section and ask for confirmation. Suggestions from Step 2 must be marked with their source so the user can distinguish inferred, researched, and manually provided information.

If `docs/` does not exist, create it before saving. If the user cancels, do not save the file — cancellation has no side effects.

### Edit Mode

Runs when `docs/trd.md` already exists. Detection is automatic — the user need not specify the mode. The goal is to keep the TRD synchronized without discarding what is already correct: the interview focuses only on divergences, sparing the user from revalidating unchanged content.

#### Step 1 — Read the current TRD

Read `docs/trd.md` in full. If it exists but is empty or corrupted (no recognizable sections), treat it as Creation Mode and tell the user.

#### Step 2 — Reanalysis and enrichment

Repeat the automatic analysis using the same criteria as Creation Mode (Step 1). The result is an "inferred current state" to compare against the existing TRD.

For **new** external dependencies detected in this reanalysis (present in the project but absent from the current TRD), apply external research enrichment (Creation Mode, Step 2) before presenting them to the user. Dependencies already documented in the TRD do not need to be researched again.

#### Step 3 — Detect divergences

Compare the TRD with the inferred state and classify divergences across all 6 sections (Stack, Architecture, Nonfunctional Requirements, External Dependencies, Conventions, Global Decisions):

- **(a) Project change not reflected in the TRD** — e.g., changed framework, new external dependency, new service in `docker-compose`, new environment variable in `.env.example`
- **(b) TRD entry no longer supported by the project** — e.g., removed dependency, abandoned convention, discontinued external service
- **(c) Ambiguous area** — a difference is found, but it is unclear whether it is a real change or a difference in interpretation
- **(d) Missing TRD section** — e.g., TRD created before Nonfunctional Requirements or External Dependencies sections existed; offer to fill it through a focused interview

If no divergence is found, report that the TRD is synchronized and finish without edits.

#### Step 4 — Focused interview

Present the divergences and offer a decision for each: **update**, **keep**, or **ignore**. Do not gather information already correct in the TRD — focus on the delta, not a full reinterview. This preserves work the user has already approved.

**ADR handling:** Preserve ADR references in the TRD by default — never remove them without explicit confirmation. If a referenced ADR is missing from the repository, mark it `*(file not found)*` and ask whether to remove the reference. ADRs with `obsolete` status remain listed with `~~title~~`.

#### Step 5 — Preview and save

Show a summary of approved changes (sections changed versus preserved) before saving. Overwrite the TRD only at the end, with all approved changes.

If the user cancels at any point, do not save — the original file remains intact. Cancellation has no side effects: losing the previous TRD would be worse than repeating the interview later.

### Decision Mode

Runs when the user asks to record a technical decision ("record the decision to…", "create an ADR", "we decided to switch from X to Y"). Independent of whether the TRD exists — ADRs live in `docs/adrs/` on their own. Create an ADR from `references/template-adr.md`.

#### When to use an ADR (and when not to)

Record only **durable, broad-impact, costly-to-reverse** decisions as ADRs — database choice, authentication strategy, architectural pattern, foundational library, API convention. A decision **local to a feature** is not an ADR: if hard to reverse (new dependency, data model, interface between slices), it belongs in the slice PLAN generated by `sdd-especificar`; if reversible (which utility to reuse, how to wire an endpoint), it need not be recorded. If the request concerns a local decision, explain and suggest the right place instead of creating an ADR.

#### Step 1 — Numbering

List `docs/adrs/` (create the directory if it does not exist). The next ADR receives the highest existing number + 1, in 3-digit `NNN` format. If none exists, start at `001`.

#### Step 2 — Draft first

Generate the complete ADR from what the user described, **without a long interview**. Infer missing Context, Alternatives Considered, and Consequences and mark each inference `*(assumption — confirm or correct)*`. The initial `status` is `accepted` when the user has already decided, or `proposed` when the decision remains open.

#### Step 3 — Supersession

If the decision replaces an earlier one, identify the old ADR:

1. In the new ADR, fill `supersedes: "NNN"`.
2. In the old ADR, fill `superseded_by: "NNN"` and change `status` to `obsolete` — the **only permitted change to an `accepted` ADR**. Edit nothing else in the old ADR.

#### Step 4 — Save and reference in the TRD

1. Save `docs/adrs/NNN-slug.md`.
2. If `docs/trd.md` exists, update the "Global Decisions" table with a new row (`#`, title, date, status, link). Render an `obsolete` ADR as `~~title~~`; never remove it.
3. If `docs/trd.md` does not exist, explain that the ADR will be indexed automatically during the next TRD Creation (Creation Mode's ADR scan covers this).
4. Suggest a commit: `docs(adr): add ADR-NNN <slug>`.

#### Immutability

An `accepted` ADR is immutable except for `status` when another ADR supersedes it. Revising a decision means creating a new ADR with `supersedes` pointing to the old one, never editing the ADR. The same discipline as PRD immutability when `completed`.

## Reference templates

- `references/template-trd.md` — canonical structure of the generated TRD with 6 required sections. Always consult it when generating or editing TRD sections.
- `references/template-adr.md` — canonical structure of an ADR generated in Decision Mode. Always consult it when creating an ADR.

## Out of scope

This skill **does not**:

- Create Epics or PRDs (the role of `write-prd`)
- Generate SPEC, PLAN, or TASKS (the role of `sdd-especificar`)
- Create ADRs outside Decision Mode — Creation and Edit Modes only reference existing ADRs in `docs/adrs/`; ADR creation is exclusive to Decision Mode
- Make business decisions — return gaps to the user
- Edit `docs/trd.md` if the user cancels the preview before saving
