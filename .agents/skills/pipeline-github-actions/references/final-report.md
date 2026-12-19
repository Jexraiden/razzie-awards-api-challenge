# Final report

In English, in this format. The result table is per job, not per run: `skipped` appears as **not tested**.

```markdown
## Result

| Workflow | Trigger tested | Job | Result |
|---|---|---|---|
| CI | pull_request | check | ✅ |
| CI | push main | publish | ✅ |
| Provisioning | workflow_dispatch | plan | ⚪ skipped — not tested |

## Specification compliance
(only when there is `docs/pipeline.md`; one ID per line)

| ID | Item | Situation | Evidence |
|---|---|---|---|
| GATE-001 | Tests before packaging | ✅ satisfied | job `verify` is a `needs` dependency of `publish` |
| SEC-003 | Federated credential for the cloud | ✅ satisfied | OIDC with a role restricted to the namespace |
| DATA-001 | Registry token readable only during deploy | ✅ satisfied | `gh secret list --env production` lists the secret; absent at repository scope |
| REQ-002 | Staging responds with the new version | ⚪ not exercised | staging deploy was not triggered |

## External verification
- (what was checked outside of GitHub and how: curl, certificate, ports, provider API, registry)

## Corrections made
- `abc1234` fix(scope): ... — cause: ...

## Not exercised
- (paths/jobs that did not run and how to test them)

## Pending
- (docs that are out of date, secrets that were leaked and should be rotated, follow-ups)
```
