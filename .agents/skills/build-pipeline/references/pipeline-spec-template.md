---
spec_format_version: 2
project: <project name>
date_created: <YYYY-MM-DD>
last_updated: <YYYY-MM-DD>
---

# Pipeline specification — <project name>

> Project CI/CD pipeline contract, platform neutral. Created and maintained by the skill
> `build-pipeline`; implemented from it (e.g.: `pipeline-github-actions`).
> It describes **policy** (what and under which rule), never **mechanism** (syntax, actions, runners).
> Terms with fixed meaning: see the skill glossary.
> Item that does not apply receives "Not defined — <reason>"; no sections are omitted.
> Origin of each item: [user] decided by the user; [project] fact inferred from the files;
> [search: source, YYYY-MM-DD] fact verified in an external source. An open item remains in Pending Items.

---

## 1. Overview

<!-- What is the project pipeline for, in 2-3 lines. List each logic pipeline
     (e.g.: application CI, deploy, infrastructure, release) and the event that triggers each one,
     in neutral terms: change in main branch, change proposal (PR/MR), creation of
     version tag, manual triggering, scheduling, completion of another pipeline. -->

<purpose in 2-3 lines>

| Pipeline | Trigger Events | What it delivers |
|---|---|---|
| `<e.g.: application CI>` | `<e.g.: proposal for change; change to main branch>` | `<e.g.: validated code and published image>` |
| `<e.g.: Deploy>` | `<e.g.: CI completion on the main branch; manual>` | `<e.g.: version in staging and, after approval, in production>` |

---

## 2. Stages and dependencies

<!-- The stages of each pipeline, in order, with what each one delivers and who it depends on.
     A stage is a unit of work with its own deliverable — not a command.
     "Runs on" tells which events the stage runs on (e.g. a publish stage that doesn't
     run for change proposals). -->

| Pipeline | Stage | Delivery | Depends on | Runs on |
|---|---|---|---|---|
| `<CI>` | `<e.g.: validate>` | `<e.g. lint, approved unit and integration tests>` | — | `<e.g. all events>` |
| `<CI>` | `<e.g.: package>` | `<e.g.: image versioned in the registry>` | `<validate>` | `<e.g. only main branch and tag>` |

```mermaid
flowchart LR
  validate --> package --> deploy_staging --> approval{{approval}} --> deploy_production
```

---

## 3. Gates

<!-- What blocks progress. Each gate has objective criteria and says what happens if it fails.
     "Bypass" is who can bypass and under what condition — or "none." -->

| ID | Before | Criterion | If it fails | Bypass |
|---|---|---|---|---|
| GATE-001 | `<e.g.: package>` | `<e.g.: all tests pass; coverage ≥ 80%>` | `<e.g.: pipeline stops; nothing is published>` | `<e.g.: none>` |
| GATE-002 | `<e.g.: deploy to production>` | `<e.g.: human approval from someone on the platform team>` | `<e.g.: deploy waits; expires in 24h>` | `<e.g.: none>` |

---

## 4. Environments and promotion

<!-- The target environments, in order of promotion. Promotion = the SAME artifact advancing from
     one environment to the next (not a rebuild). Tell us how each promotion happens. -->

| Order | Environment | Destination | How it receives the version | Human approval |
|---|---|---|---|---|
| 1 | `<e.g.: staging>` | `<e.g. staging Kubernetes cluster>` | `<e.g.: automatic after CI on the main branch>` | `<no>` |
| 2 | `<e.g. production>` | `<e.g.: production Kubernetes cluster>` | `<e.g.: promotion of the validated artifact in staging>` | `<yes — GATE-002>` |

**Rollback:** `<e.g.: redeploy the previous version of the same artifact; manual>`

---

## 5. Identity and access

<!-- With what identity does the pipeline act and the MINIMUM that each use needs. Policy, not
     mechanism: "reads repository", not "permissions: contents: read".
     Credential type: short-term federated (preferable when destination accepts) or
     long-lasting static (say why). -->

| ID | Who/which stage | Access | Minimum level | Credential Type |
|---|---|---|---|---|
| SEC-001 | `<e.g.: all>` | `<project repository>` | `<read>` | `<pipeline's own identity>` |
| SEC-002 | `<e.g.: package>` | `<image registry>` | `<write only to the image repository>` | `<e.g.: static — the registry does not accept federation>` |
| SEC-003 | `<e.g.: deploy>` | `<e.g.: cloud / production cluster>` | `<e.g.: deploy in the application namespace>` | `<short-term federated>` |

---

## 6. Sensitive data

<!-- The sensitive data that the PIPELINE stores and uses, one per line. Just the scope of the pipeline:
     application secret that the pipeline does not touch remains outside (the access limit to it, if
     relevant, see section 5). Describe the data, never the name of the variable that stores it.
     Federated credentials do not store sensitive data and do not appear here.
     "Who can read" is the stage and environment; an execution coming from a change proposal is
     a reader that needs to be told explicitly (can or can't).
     "Validity" of a credential issued by a provider is a verified fact: source and date. -->

| ID | Data | Used for | Saved in | Who can read | Who provides the value | Validity and renewal |
|---|---|---|---|---|---|---|
| DATA-001 | `<e.g.: write token in the image registry>` | `<SEC-002>` | `<e.g.: CI platform secrets vault>` | `<e.g.: packaging stage, including change proposals (only reading base images)>` | `<e.g.: person; the value never passes through the agent>` | `<e.g.: no expiration; manual renewal if revoked>` |
| DATA-002 | `<e.g.: cluster access credential>` | `<SEC-003>` | `<e.g.: secret vault, restricted to the production environment>` | `<e.g.: only the deployment stage in production; never a change proposal>` | `<e.g.: person>` | `<e.g.: 7 days [search: provider docs, YYYY-MM-DD]; manual renewal>` |

No data from this section appears in logs, artifacts, or images.

---

## 7. Operational restrictions

<!-- Limits that the implementation needs to respect, as a policy. -->

| Dimension | Restriction |
|---|---|
| Maximum time | `<e.g.: complete CI within 10 min; deploy within 15 min>` |
| Execution budget | `<e.g.: limited — do not run for documentation-only changes>` |
| Concurrency | `<e.g.: one deploy per environment at a time; new CI execution on the same branch cancels the previous one>` |
| Where it performs | `<e.g.: no restriction / requires an internal network because <reason>>` |
| Artifact retention | `<e.g.: branch images for 30 days; forever tagged versions>` |

---

## 8. Delivery criteria

<!-- What, checked OUTSIDE the CI platform, proves that the pipeline delivered. "The job was
     green" is not a criterion: it is what needs to be true in the world after it turns green. -->

| ID | Pipeline | Verifiable criterion | How to check |
|---|---|---|---|
| REQ-001 | `<CI>` | `<e.g.: image with the commit tag exists in the registry>` | `<e.g.: query the registry by tag>` |
| REQ-002 | `<Deploy>` | `<e.g.: the staging application responds 200 in the health check with the new version>` | `<e.g.: request to the health endpoint and version checking>` |

---

## Pending Items

<!-- Open Items: decisions that the user has postponed, each with a reason and what unlocks it.
     "None" if none. -->

- <e.g.: GATE-002 tool (lint) — the project does not have a linter; unlocks upon implementation, with the choice registered in the TRD>
