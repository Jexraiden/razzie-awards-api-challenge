---
status: proposed
date: 2026-09-14
---

# ADR 003: Task list read cache

## Context

Listing tasks could become slow with many associated reminders.

## Alternatives Considered

- No cache: read directly from storage.

## Decision

Maintain a read cache invalidated on every write.

## Consequences

Another potential source of inconsistency to manage.
