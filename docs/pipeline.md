---
spec_format_version: 2
project: Razzie Awards API
date_created: 2026-12-19
last_updated: 2026-12-19
---

# Pipeline specification — Razzie Awards API

> CI policy for pull requests. `[user]` marks owner decisions; `[project]` marks repository facts.

## 1. Overview

| Pipeline | Trigger events | What it delivers |
| --- | --- | --- |
| Pull request CI | Every change proposal targeting the default branch, including forks [user] | A required result for documentation-only changes or validated application changes [user] |

## 2. Stages and dependencies

| Pipeline | Stage | Delivery | Depends on | Runs on |
| --- | --- | --- | --- | --- |
| Pull request CI | Classify changes | Documentation-only or application-impacting result | — | Every change proposal |
| Pull request CI | Validate application | Container build, integration tests, formatting, static analysis, live readiness and data response | Classify changes | Application-impacting proposals |
| Pull request CI | Report gate | One stable result for merge protection | Classification and applicable validation | Every change proposal |

## 3. Gates

| ID | Before | Criterion | If it fails | Bypass |
| --- | --- | --- | --- | --- |
| GATE-001 | Merge | Every changed path is under `docs/**` or `.sdd/**`, or is `README.md`, to qualify as documentation-only [user] | Run full application validation; classification errors fail the gate | None |
| GATE-002 | Merge of application-impacting proposal | Build, integration suite, Pint check, PHPStan/Larastan level 5, and live readiness and imported-data checks all pass within bounded time [user] | Required result fails; relevant service logs are available | None |
| GATE-003 | Merge | A stable required result is reported for every proposal, including documentation-only proposals [user] | Merge is blocked when repository settings permit | None |

## 4. Environments and promotion

Not defined — this pipeline does not deploy or promote an artifact [user].

**Rollback:** Not defined — no deployment occurs.

## 5. Identity and access

| ID | Who/which stage | Access | Minimum level | Credential type |
| --- | --- | --- | --- | --- |
| SEC-001 | All stages | Project repository | Read only [user] | Pipeline's own identity |

## 6. Sensitive data

No sensitive data is stored or read by this pipeline, including for proposals from forks [user]. No sensitive data appears in logs or artifacts.

## 7. Operational restrictions

| Dimension | Restriction |
| --- | --- |
| Maximum time | Complete within 15 minutes [user] |
| Execution budget | Skip expensive application validation for documentation-only proposals [user] |
| Concurrency | Cancel an older execution when a newer execution starts for the same proposal [user] |
| Where it performs | GitHub-hosted execution [user] |
| Artifact retention | Not defined — no persistent build artifact is delivered |

## 8. Delivery criteria

| ID | Pipeline | Verifiable criterion | How to check |
| --- | --- | --- | --- |
| REQ-001 | Pull request CI | Documentation-only proposal has a passing required result without application checks [user] | Inspect the proposal's result and executed stages |
| REQ-002 | Pull request CI | Application-impacting proposal passes all checks and serves imported data [user] | Inspect run evidence and the live HTTP response during validation |
| REQ-003 | Pull request CI | Deliberately failing application proposal cannot merge [user] | Inspect failed run and merge eligibility |

## Pending Items

- Repository administration may prevent configuring the required result; verify access during implementation and report the exact pending setting if blocked.
