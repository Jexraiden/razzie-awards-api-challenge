# Consolidation gate (Phase 4)

The brainstorm gate is where the user reviews all decisions at once. Here they also decide which candidate ADRs become records — preventing a decision reversed midway through the conversation from becoming a document.

## 1. Present

Alongside the normal brainstorm consolidation (`Decision | Choice | Justification | Status` table), show candidate ADRs with the destination indicated by their status:

| Candidate                              | Decision                    | Consolidation status | Destination                         |
| -------------------------------------- | --------------------------- | -------------------- | ----------------------------------- |
| queue between ingestion and processing | queue, not synchronous call | Decided              | record as `accepted`                |
| identity provider                      | —                           | Open                 | record as `proposed` + pending item |
| read cache                             | —                           | reversed             | do not record                       |

Also show glossary terms recorded during the session for one final review.

## 2. Record after explicit user validation

In a batch, one ADR per candidate, through `write-trd` in Decision Mode with an explicit sentence — "record the decision to use X, status accepted; discarded alternative: Y; reason: Z":

- **Decided** → ADR with `status: accepted` (immutable from then on; revision means a new ADR with `supersedes`).
- **Open** → ADR with `status: proposed` and the pending item recorded with what unblocks it.
- **Reversed** → nothing to record.

Announce each in one line: `ADR-00N <status>: <title>`.

## 3. Generate the TRD

Invoke `write-trd` — Creation Mode if `docs/trd.md` does not exist, Edit Mode if it does — passing the consolidation as the source document. A project without code has nothing to analyze: explicitly tell the skill that the consolidation is the source. The mapping:

| From the lens                                   | To the TRD                                                |
| ----------------------------------------------- | --------------------------------------------------------- |
| Technical requirements (constraining decisions) | Architecture and Stack                                    |
| Nonfunctional checklist                         | Nonfunctional Requirements                                |
| External integrations                           | External Dependencies                                     |
| Accepted ADRs                                   | Global Decisions (the table is maintained by `write-trd`) |

Include the source and check date for Verified items.

## 4. Next steps

Suggest, without executing:

- saving the brainstorm document (`docs/brainstorm-{slug}.md`), if it does not exist yet;
- `write-prd` in a new session, using the brainstorm document as the source, to formalize the business requirements gathered through the lens.
