# ADR criteria

An ADR records a decision that a future reader needs to understand so they do not undo it by mistake. Too many ADRs drown out the important ones; therefore, the threshold requires all three conditions together.

## The three conditions

1. **Constrains other decisions or is costly to reverse** (the specification lens's threshold). If changing it later forces other parts to be redone, it is architecture.
2. **Surprising without context.** Someone reading the code would ask, "Why did they do it this way?"
3. **Resulted from a real trade-off**, with a discarded alternative recorded in the conversation. Without an alternative, it is not a decision — it is a stack fact.

If one is missing, it is not an ADR.

## What usually qualifies

- Architectural shape: "ingestion and processing communicate through a queue, not a synchronous call."
- Technology with lock-in: database, message bus, identity provider, deployment target — those that would take weeks to replace, not just any library.
- Boundary and scope: "customer data belongs to module X; others refer to it only by ID."
- Deliberate departure from the obvious path: "manual SQL instead of an ORM, because Y."
- Constraint invisible in code: "cannot use a paid managed service," "response below 200 ms under a partner contract."
- An alternative rejected for a non-obvious reason — so no one proposes it again six months later.

## Where nonqualifying items go

| Case | Destination |
| --- | --- |
| Stack fact without a discussed alternative | TRD Stack section, at the gate |
| Decision local to a feature | feature specification, later |
| Reversible preference with no cost | nowhere — decide while building |
| Decision still Inferred | wait for user confirmation |
| Open decision | `proposed` ADR recorded at the gate, with the pending item that unblocks it |
