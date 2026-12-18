# TRD — tasks

## Stack

- Node.js ≥ 22, ES modules, no runtime dependencies.
- Tests: `node --test` (command: `npm test`).

## Architecture

- Architectural pattern: one domain module (`src/tasks.js`) exporting pure functions over in-memory storage.
- Main directory structure: `src/` for code, `test/` for tests.

## Nonfunctional Requirements

- Local use, one user, small volume (hundreds of tasks).

## External Dependencies

None.

## Conventions

- **Tests:** one `test/<capability>.test.js` file per domain capability; test names describe behavior.
- **Error handling:** invalid input throws `Error` with an English message.

## Global Decisions

| # | Title | Date | Status | Link |
|---|---|---|---|---|
| 001 | In-memory storage | 2026-09-01 | accepted | [ADR-001](adrs/001-in-memory-storage.md) |
| 002 | Scheduling queue for reminders | 2026-09-14 | proposed | [ADR-002](adrs/002-scheduling-queue.md) |
| 003 | Task list read cache | 2026-09-14 | proposed | [ADR-003](adrs/003-read-cache.md) |
