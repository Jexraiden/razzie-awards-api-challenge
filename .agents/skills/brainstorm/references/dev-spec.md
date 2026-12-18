# Lens: development project specification

Reference for the "development project specification" area of the `brainstorm` skill. Load only after the area has been inferred and confirmed.

**What this lens produces:** complete business and architecture requirements, with every inference visible and every external fact verified.

**What it does not produce:** the spec. The brainstorm is the **basis for creating** the specification — it preserves reasoning, discarded alternatives, and pending items, precisely what a final document removes. Whoever writes the spec later consumes this material; they do not receive a finished spec.

The Rigor protocol in `SKILL.md` still applies to every item — nothing remains implicit by omission.

---

## 1. Business requirements

What to gather before any technical decision:

- **Real problem** — what hurts today, not the solution the user has already imagined. If the idea arrived as a solution, reframe it (Phase 2's Reframing).
- **Who uses it** — user profiles and what each needs to do.
- **What the system must enable** — capabilities in business language.
- **Business rules** — what is allowed, forbidden, calculated, and must be auditable.
- **What is explicitly out of scope** — as important as what is in scope; unstated exclusions are an easy source of rework.

---

## 2. Technical requirements — the boundary

A technical requirement here means **architecture and high-level implementation**, never code detail.

Simply saying "do not go into code" is insufficient — the conversation naturally slides toward specifics. Use this operational criterion:

> **Include what constrains other decisions or is costly to reverse. Exclude what merely fills in an existing decision.**

| Include (constraining decision)                                                       | Exclude (implementation detail)                              |
| ------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| "Asynchronous communication between ingestion and processing, via a queue"            | designing endpoints, verbs, payloads                         |
| "Relational, transactional data; tenants isolated by schema"                          | modeling tables, columns, indexes                            |
| "Authentication delegated to an external identity provider; role-based authorization" | selecting a library, writing middleware                      |
| "Job state must survive a restart"                                                    | choosing where to store it when that constrains nothing else |
| "Must run without a paid managed service" (stated constraint)                         | estimating monthly cost, sizing instances                    |

When unsure, test this: **if changing it later forces other parts to be redone, it is architecture — record it. If it is only a local choice someone makes during implementation, do not record it.**

---

## 3. Nonfunctional checklist

Without a checklist, "leave nothing open" deteriorates into "leave nothing open **that I remembered**." Go through every item and assign a status (Decided, Inferred, Verified, or Open):

- **Volume and scale** — how many users, how many records, expected growth.
- **Response time** — what must be immediate and what can be asynchronous.
- **Authentication and authorization** — who can enter and who can do what.
- **Sensitive data** — is there personal, financial, or regulated data? This constrains where it runs and who has access.
- **Availability and fault tolerance** — what happens on failure, what cannot be lost, what can be redone.
- **External integrations** — which third parties the system depends on and what happens when one fails.
- **Where it runs** — environment and infrastructure constraints.
- **Who operates it** — who maintains it after delivery; this changes how much automation and observability are required.
- **Stated constraints** — budget as a limit ("no paid service"), mandated stack, deadline as an external fact already given by the user.

---

## 4. Traceability

**Every technical requirement points to the business requirement it serves.**

This is a cheap, critical check: an orphan technical requirement that serves no stated need is overengineering with a nice name. When one appears, there are two honest outcomes: either the business requirement existed and was not gathered (gather it), or the technical decision is unjustified (remove it).

---

## 5. External research — stack, versions, and tools

Nothing about a stack, library version, or tool comes from model memory. Training has a cutoff, and a version error can spread throughout the spec unnoticed.

The trigger is **volatility**, not subject matter:

| Always check                                                     | No need to check                                |
| ---------------------------------------------------------------- | ----------------------------------------------- |
| Current / stable / LTS version of a runtime, framework, database | Stable concept (what a queue or idempotency is) |
| Is the library still maintained? Is it deprecated?               | Classic architectural trade-off                 |
| Does the feature exist in that version?                          | The user's business rule                        |
| Compatibility between chosen stack components                    | Anything the user has already stated            |
| Does the tool actually cover the stated use case?                | The structure of the conversation itself        |

**Source order:** Context7 for library, framework, SDK, or CLI documentation; web search for what Context7 does not cover — whether a project is still active, deprecation announcements, comparisons, community status.

Each such item becomes **Verified**, with source and date checked. The date is not bureaucracy: on a future resumption, it shows what has aged without redoing everything.

**Calibration.** Research deeply what is costly to reverse; for the rest, verify the essentials and move on. Comparing eight alternatives for a decision that constrains nothing burns conversation time without improving the spec.

**Be careful with sources.** A project page promotes its product, and vendor documentation describes the happy path. Record what the source claims — the choice still belongs to the user, using the source as input.

---

## 6. Always out of scope

Never produce these under this lens, even if the conversation drifts there:

- **Numeric estimates** of effort, size, or cost
- **Schedules**, dated phases, delivery sequencing
- **Code**, pseudocode, implementation snippets
- **Endpoints**, field-by-field API contracts
- **Table models**, columns, indexes

Cost appears **only as a user-stated constraint** ("must run cheaply," "no paid managed service") — never as an estimated number.

If the user explicitly asks for an item on this list, that exits brainstorm mode: deliver consolidation first, then handle the request as the next task with the appropriate tool.

---

## 7. Document outline (Phase 5)

Fixed order — overrides the emerging outline in `SKILL.md`:

```markdown
# Brainstorm — {topic}

**Lens:** development project specification
**Last session:** {date}

## Problem

## Business requirements

## Technical requirements
<!-- each one points to the business requirement it serves -->

## Nonfunctional requirements

## Statuses
<!-- table: Item | Status | Source/Premise | Date -->

## Discarded alternatives

## Pending items
<!-- each with its reason and what unblocks it -->
```

Every item carries its **reasoning**, not just the verdict: why this choice, what was discarded, what the premise assumes. This layer distinguishes the basis for a spec from the spec itself — and makes resumption possible.
