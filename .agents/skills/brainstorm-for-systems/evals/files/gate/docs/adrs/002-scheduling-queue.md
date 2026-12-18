---
status: proposed
date: 2026-09-14
---

# ADR 002: Scheduling queue for reminders

## Context

Reminders must fire when a task is due without scanning storage.

## Alternatives Considered

- Polling every minute: discarded because it does not scale and delays reminders by up to 60 seconds.

## Decision

Use a scheduling queue with a delayed job for each reminder.

## Consequences

Introduces a worker process and a queue dependency.
