---
adr_number: "001"
status: accepted
created: 2026-09-01
supersedes: ""
superseded_by: ""
---

# ADR 001: In-memory storage

## Context

The app is personal and local; persistence across runs is not yet a requirement.

## Alternatives Considered

- SQLite: would require a native dependency and migrations for an insignificant volume.
- JSON file: simple, but introduces concurrent writes without a benefit now.

## Decision

Store tasks in an in-memory array inside `src/tasks.js`.

## Consequences

Everything is lost on restart. When persistence becomes a requirement, this ADR is superseded.
