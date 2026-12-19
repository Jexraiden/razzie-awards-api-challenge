# Local Agent Delivery Workflow

This workflow applies to each production implementation stage. The stage plan supplies scope and acceptance criteria; the [review contract](review-contract.md) and [quality gates](quality-gates.md) govern validation. The challenge requirements and accepted ADRs remain authoritative.

1. The project owner approves a bounded stage plan identifying requirements, deliverables, and acceptance criteria.
2. An implementation agent works locally and reports changed files, commands run, results, and known limitations.
3. By default, the coordinating agent starts a separate reviewer agent with the stage plan, relevant requirements, accepted decisions, diff, and implementation report. The reviewer does not receive the implementer's conclusions as proof.
4. The reviewer executes the applicable checks and issues a written pass or fail report. A failed review stops delivery. The project owner evaluates findings and assigns corrections to an implementation agent. Every correction receives a new review of the resulting diff.
5. A passed review permits the coordinating agent to create a branch and pull request. The pull request includes the stage scope, review report, and test evidence. GitHub Actions runs the automated checks again against the proposed change.
6. The project owner assesses the pull request and CI results and alone decides whether to merge.

## Manual review exception

The project owner may explicitly disable the automatic reviewer call for a stage. In that case, delivery pauses before pull request creation until the reviewer is invoked manually and passes. The exception does not count as review approval.

## Enforcement boundary

Agent instructions can establish the default call, but cannot alone enforce it. Before using automatic pull request creation, the local workflow must have a reliable gate that requires a recorded reviewer pass for the current commit. A changed commit invalidates that pass. CI is a separate gate and does not replace local review.

The precise local orchestration command and GitHub Actions implementation are pending. Do not claim those controls are active until they have been implemented and verified.

## Stage plan minimum

Each stage plan identifies the requirement sources, intended change, excluded work, acceptance criteria, applicable checks, and evidence expected from implementation and review. Keep plans with their stage artifacts; avoid repeating global requirements or ADR text.
