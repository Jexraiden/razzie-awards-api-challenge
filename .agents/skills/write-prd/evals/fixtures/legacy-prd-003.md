---
prd_number: "003"
status: ready
priority: high
created: 2026-01-10
issue: "#42"
depends_on: ["001"]
references: []
---

# PRD 003: Email invitations

## 1. Context

Administrators need to invite members to an organization.

## 2. Proposed solution

Send individual email invitations valid for seven days.

### Out of scope

- Bulk invitations.

## 3. Features

### US01: Send invitation

As an administrator, I want to invite someone to join the organization.

**Rules:**
- The invitation expires in seven days.

**Edge cases:**
- Email already invited → report that a pending invitation exists.

### US02: Accept invitation

As an invitee, I want to accept the invitation to join the organization.

**Rules:**
- An invitation can be accepted only once.

**Edge cases:**
- Invitation already accepted → open the existing organization.

## 4. Business flow

Administrator sends → invitee receives → invitee accepts.

## 5. Acceptance criteria

| Criterion | Business reason | How to verify |
|---|---|---|
| A valid invitation adds the member | Enable collaboration | End-to-end test |

## 6. Milestones

### Milestone 1: Invitation sending available

**Why this is a milestone:** administrators can begin adding members.

**Features:** US01

**Acceptance checklist:**
- [x] Invitation email is sent.

**Approver:** Product Manager

### Milestone 2: Joining by invitation available

**Why this is a milestone:** invitees can join the organization.

**Features:** US02

**Acceptance checklist:**

- [ ] A valid invitation adds the member.

**Approver:** Product Manager

## 7. Risks and dependencies

Depends on PRD 001.

## 8. References

None.

## 9. Decision log

- **2026-01-10:** invitation expires in seven days. Reason: limit exposure.
