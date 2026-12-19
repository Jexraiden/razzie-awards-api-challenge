# GitHub Actions YAML best practices

Prescriptive guide for writing and reviewing workflows. Apply conventions directly to the code without explaining every decision — the goal is consistency, security and performance. The **Lessons from real pipelines** section (at the end) contains rules that came from pipelines that failed on the first run; they are worth as much as the others.

## When to go deeper

The guides alongside (`references/`) delve into the “why” of practices and cover real-world cases. Charge on demand when:

| Scenario | Reference |
|---|---|
| Writing workflow first, inheriting workflow and not understanding, deciphering `${{ ... }}`, debugging "didn't run" | `references/workflow-anatomy.md` |
| Before adding secret, writing workflow in PR, deploying to cloud, someone mentions OIDC/RCE | `references/pipeline-security.md` |
| CI went over 5 minutes and it hurts, copying 8 steps in 4 workflows, new push in PR doesn't cancel previous one | `references/performance-and-reuse.md` |

## Workflow structure

Every workflow has at least `name`, `on` and `jobs`. Arrange in the order: `name → on → permissions → concurrency → env → jobs`.

```yaml
name: CI

on:
  push:
    branches: [main]
  pull_request:

permissions:
  contents: read

concurrency:
  group: ci-${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: ${{ github.event_name == 'pull_request' }}

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with:
          node-version: "20"
          cache: npm
      - run: npm ci
      - run: npm test
```

## Triggers

### Principles

- Be specific — `push` without filter runs on every push, including temporary branches
- Separate workflows by purpose (CI to PR, release to tag) instead of a mega-workflow with internal logic

### Common Triggers

```yaml
on:
  push:
    branches: [main]
    paths-ignore: ["**.md", "docs/**"]

  pull_request:
    types: [opened, synchronize, reopened]

  workflow_dispatch:
    inputs:
      environment:
        type: choice
        options: [staging, prod]

  schedule:
    - cron: "0 3 * * *"  # daily at 3am UTC
```

### `pull_request` vs `pull_request_target`

- Use **`pull_request`** for normal CI — runs in fork context, without secrets
- **`pull_request_target` is dangerous** — runs in the context of the base repo with available secrets, but can execute fork code. CER Risk
- If you need `pull_request_target` (e.g. commenting on fork PR), **never** checkout the fork code in the same job

## Permissions

### Default restricted

- Declare `permissions:` at the workflow level — GitHub's default is too broad
- Start with `permissions: contents: read` and add only what is needed
- Scope per job when possible — jobs that only test do not need to write to `contents`

```yaml
permissions:
  contents: read

jobs:
  release:
    permissions:
      contents: write       # to create release
      id-token: write       # for OIDC
    runs-on: ubuntu-latest
```

## Secrets and OIDC

### OIDC instead of long-lived credentials

- Prefer OIDC to authenticate across clouds (AWS, GCP, Azure, HashiCorp Vault) — no long-lived secrets stored
- OIDC requires `permissions: id-token: write` in job
- Configure trust relationship in the cloud restricting by `sub` (repo, branch, environment)

```yaml
permissions:
  id-token: write
  contents: read

steps:
  - uses: aws-actions/configure-aws-credentials@v4
    with:
      role-to-assume: arn:aws:iam::123:role/gh-deploy
      aws-region: us-east-1
```

### When long-lived secrets are inevitable

- Use `environments` with required reviewers for sensitive secrets
- Rotate regularly
- Never log secrets — GitHub masking does not cover transformations (base64, split)

## Parallel Jobs and `needs`

- By default, jobs run in parallel — use `needs:` only for real dependencies
- Separate lint/test/build into separate jobs — faster feedback and clearer logs

```yaml
jobs:
  lint:
    runs-on: ubuntu-latest
    steps: [...]

  test:
    runs-on: ubuntu-latest
    steps: [...]

  build:
    needs: [lint, test]
    runs-on: ubuntu-latest
    steps: [...]
```

## Matrix strategy

- Use matrix to run the same job in multiple configurations (versions, OSes)
- `fail-fast: false` when each combination is informative — avoids aborting them all at the first fail
- `include` and `exclude` for specific combinations

```yaml
strategy:
  fail-fast: false
  matrix:
    node: ["18", "20", "22"]
    os: [ubuntu-latest, windows-latest]
    exclude:
      - os: windows-latest
        node: "18"
```

## Cache

### Use setup actions with built-in caching

- `actions/setup-node@v4` with `cache: npm` already manages package manager cache
- `actions/setup-go@v5`, `actions/setup-python@v5`, `actions/setup-java@v4` — ditto

### `actions/cache` for manual caching

- Cache key must include hash of lock files — `key: ${{ runner.os }}-deps-${{ hashFiles('**/package-lock.json') }}`
- `restore-keys:` with prefixes for partial hits

```yaml
- uses: actions/cache@v4
  with:
    path: ~/.cargo
    key: ${{ runner.os }}-cargo-${{ hashFiles('**/Cargo.lock') }}
    restore-keys: |
      ${{ runner.os }}-cargo-
```

## Concurrency

- PRs: cancel old runs when pushing again (`cancel-in-progress: true`)
- `main`: never cancel — ensures every commit has a complete run
- Differentiate by `github.ref` in `group`

```yaml
concurrency:
  group: ${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: ${{ github.event_name == 'pull_request' }}
```

## Reusable workflows

- Extract shared workflows (common test suite, deploy pipeline) into `.github/workflows/*.yml` with `on: workflow_call`
- Declare `inputs` and `secrets` explicitly
- Version via tag/SHA when calling from another repo

```yaml
# .github/workflows/deploy.yml
on:
  workflow_call:
    inputs:
      environment:
        type: string
        required: true
    secrets:
      DEPLOY_TOKEN:
        required: true

# Usage
jobs:
  deploy-staging:
    uses: ./.github/workflows/deploy.yml
    with:
      environment: staging
    secrets:
      DEPLOY_TOKEN: ${{ secrets.DEPLOY_TOKEN }}
```

## Composite actions

- Extract repeated step sequences in composite action (`.github/actions/<name>/action.yml`)
- Lighter than reusable workflow — does not create new jobs
- Useful for common setup (checkout + setup + login)

```yaml
# .github/actions/setup-node-project/action.yml
name: Setup Node Project
runs:
  using: composite
  steps:
    - uses: actions/setup-node@v4
      with:
        node-version: "20"
        cache: npm
    - run: npm ci
      shell: bash
```

## Action before script

Each glue step of the workflow (installing a tool, authenticating to a registry or cluster,
render manifests, deploy, wait for rollout) uses an **official** action, instead of a
`run:` scripted. Official is any action from a **verified creator on GitHub Marketplace**: o
tool owner (`docker/*`, `hashicorp/*`), GitHub (`actions/*`) or another company
checked (`Azure/*`). The action concentrates the behavior tested by the supplier; the script of
glue needs to be written, reviewed, and maintained by the project.

The project's own toolchain commands (`uv run pytest`, `npm test`, `make build`)
continue in `run:`: they are the project, not glue.

### Choose the action

For each glue step:

1. **Look for the action** from the tool provider or target.
2. **Check instantly**: the verified creator badge (action page on the Marketplace), the
   latest release and repository activity. Check the Marketplace page, web search or
   a documentation MCP; `gh api repos/<owner>/<action>/releases/latest` shows the release.
   Seal and activity change: what counts is the consultation, registered with source and date in the plan, never
   the memory.
3. **Confirmed seal**: use, with pin by SHA (below).
4. **Unconfirmed seal**: present the action to the user before using it, with the publisher,
   latest release, the repository activity and what it does with the secrets it receives. Use only
   with his approval.
5. **Action refused or non-existent**: run the official image of the tool stuck in the digest
   (`docker run ghcr.io/<owner>/<tool>@sha256:...`), which is immutable and requires no script
   installation.

## Action pinning

Every action, whether verified or not, is bound by the full SHA of the commit, with the version in comment.
The seal guarantees the publisher, not the code: a tag (`@v4`) is changeable, and the maintainer or whoever
compromising his account can move it to another commit.

```yaml
- uses: actions/checkout@b4ffde65f46336ab88eb53be808477a3936bae11  # v4.1.1
```

Use Dependabot or Renovate to keep SHAs up to date.

## Conditional steps

- `if:` to execute conditionally — uses GitHub expressions syntax
- Centralize conditionals in steps or jobs, not in each shell command

```yaml
- name: Publish image
  if: github.ref == 'refs/heads/main' && github.event_name == 'push'
  uses: docker/build-push-action@c3c9e263c25d99ce0380d002d59b67737d91b0dc  # v7.4.0 (queried 2026-12-15)
  with:
    push: true
    tags: ${{ vars.REGISTRY }}/app:${{ github.sha }}
```

## Outputs between jobs

- Declare `outputs:` in the producer job, reference via `needs.<job>.outputs.<name>` in the consumer
- In the step, use `echo "name=value" >> $GITHUB_OUTPUT` — never the legacy `::set-output::`

```yaml
jobs:
  version:
    runs-on: ubuntu-latest
    outputs:
      tag: ${{ steps.meta.outputs.tag }}
    steps:
      - id: meta
        run: echo "tag=v$(date +%s)" >> $GITHUB_OUTPUT

  publish:
    needs: version
    runs-on: ubuntu-latest
    steps:
      - run: echo "Tagging as ${{ needs.version.outputs.tag }}"
```

## Environments

- Use `environments` from GitHub to separate staging/prod with protections
- Required reviewers + wait timer + deployment branches

```yaml
jobs:
  deploy:
    environment:
      name: production
      url: https://api.example.com
    steps: [...]
```

## Anti-patterns

- `pull_request_target` with PR code checkout in the same job — RCE in fork
- Secrets in logs (`echo ${{ secrets.TOKEN }}`) or in job outputs
- `actions/checkout@master` or any floating tag in sensitive workflows
- `permissions:` missing — workflow inherits broad permissions from repo
- `if: always()` in deployment step — deploys even when tests fail
- A mega-workflow with 500 lines instead of dividing into jobs/reusable workflows
- Matrix without `fail-fast: false` when combinations are independent — loses diagnostic information
- Key cache without lock file hash — cache never invalidates, build picks up old artifacts
- Long-lived cloud credentials in secrets when OIDC is supported
- `concurrency` without `github.ref` in group — cross-PR cancellation

## Lessons from real pipelines

Rules that were born from pipelines that only failed when they actually ran. Each one cost at least one run.

### Every workflow that changes state has a retry path

Apply/deploy workflow triggered only by `push` + `paths` cannot be reprocessed after an external failure (secret corrected, resource registered in the cloud) without an artificial commit. Include `workflow_dispatch` **and** make the jobs' `if:` accept the event — otherwise the "Run workflow" button triggers a run without any jobs.

```yaml
on:
  push:
    branches: [main]
    paths: ["terraform/**", "ansible/**", ".github/workflows/provisionamento.yml"]
  pull_request:
    paths: ["terraform/**", "ansible/**", ".github/workflows/provisionamento.yml"]
  workflow_dispatch:

jobs:
  apply:
    if: github.ref == 'refs/heads/main' && (github.event_name == 'push' || github.event_name == 'workflow_dispatch')
```

### `paths` includes its own workflow

Without this, a correction made only in the YAML of the workflow will not trigger the corrected workflow.

### Don't count on the first push to trigger

In a newly created repository, the first `git push` with workflow filtered by `paths` was already observed without generating any runs. Plan the first shot via `gh workflow run` and confirm with `gh run list` — don't wait for the push.

### PR gates do not protect what runs outside of PR

Jobs with `if: github.event_name == 'pull_request'` (plan, lint, validate) are `skipped` in push/dispatch. If apply in main can run without having gone through PR (dispatch, direct push), it needs to repeat the cheap gates (`fmt -check`, `validate`, lint) or depend on them via `needs:`.

### No external configuration placeholder

Organization/workspace name of the remote backend, SSH key name on the provider, repository name on the registry: if the value was assumed and not confirmed, mark with comment `# CONFIRM:` and list in the preflight report. A plausible placeholder (`organization = "my-org"`) passes `terraform validate` and only fails on remote init.

### Concurrency shared between workflows

Two workflows in the same `concurrency.group` (e.g.: provisioning and deployment in the same environment) form a queue of **one** pending: a third run cancels the previous pending. Acceptable, but document it in the workflow.

### Temporary firewall for the runner

When the runner needs to reach a closed port (SSH, Kubernetes API), open it only for the runner's IP (/32), remove orphan rules first, mask the IP (`::add-mask::`) and close in a step with `if: always()`.

### Test that parses YAML proves structure, not execution

Unit test that reads the workflow with a YAML lib confirms triggers and `needs`, but does not catch the wrong container uid, firewall, database permission or credential. Only a real run (PR before the merge) validates execution.
