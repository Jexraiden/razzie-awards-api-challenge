# Anatomy of a workflow

> **When to read:** when writing your first workflow, when you inherit a workflow and don't know what each part does, when the workflow "went up" but didn't run and you don't understand why, when you need to understand context/expressions/outputs.

## Index

1. [The mental model: workflow, job, step, runner](#the-mental-model-workflow-job-step-runner)
2. [Commented anatomy of a CI workflow](#commented-anatomy-of-a-ci-workflow)
3. [Events: what makes a workflow trigger](#events-what-makes-a-workflow-trigger)
4. [Context and expressions: `${{ ... }}` deciphered](#context-and-expressions----deciphered)
5. [Parallel vs sequential jobs with `needs`](#parallel-vs-sequential-jobs-with-needs)
6. [Outputs between jobs](#outputs-between-jobs)
7. [Common beginner mistakes](#common-beginner-mistakes)

---

## The mental model: workflow, job, step, runner

Four concepts that confuse beginners. Let's separate.

### Workflow

A YAML file at `.github/workflows/`. Describes **a complete pipeline**.

```
.github/
└── workflows/
    ├── ci.yml          ← one workflow
    ├── release.yml     ← outro workflow
    └── nightly.yml     ← outro
```

Each file is independent. You can have 1 or 50 workflows in a repo. Convention: file by purpose (CI, release, separate scheduled jobs, deploy a staging, deploy a prod).

### Job

A workflow has one or more **jobs**. Each job:

- Runs on a **runner** (fresh virtual machine, Linux or Windows or macOS)
- It is **isolated** from other jobs (filesystem, processes)
- By default, **runs in parallel** with other jobs in the same workflow

```yaml
jobs:
  test:
    runs-on: ubuntu-latest
    # ...

  lint:
    runs-on: ubuntu-latest
    # ...
```

`test` and `lint` run on different runners at the same time, without direct communication.

### Step

A job has **steps**. Each step:

- It is a shell command (`run:`) or use of an action (`uses:`)
- Runs **sequentially** (in order) **on the same runner**
- Share filesystem with other steps of the same job

```yaml
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4    # step 1: clone the repository
      - uses: actions/setup-node@v4   # step 2: install Node.js
        with:
          node-version: "20"
      - run: npm ci                    # step 3: install dependencies
      - run: npm test                  # step 4: run tests
```

The steps run one after the other, on the same runner, in the same directory.

### Runner

The virtual machine where the job runs. GitHub offers managed runners:

- `ubuntu-latest` (Ubuntu 22.04 or similar)
- `windows-latest`
- `macos-latest`

You can also use **self-hosted runners** (your own machine/cluster), useful for accessing internal resources or having specific hardware.

Each job gets a new runner. When the job ends, runner is discarded. State does not persist between jobs in the same workflow.

### The mental diagram

```
Workflow (ci.yml)
│
├── Job "test" ───────────────► Runner A (Ubuntu novo)
│   ├── Step: checkout
│   ├── Step: setup-node
│   ├── Step: npm ci
│   └── Step: npm test
│
├── Job "lint" ───────────────► Runner B (Ubuntu novo, paralelo a A)
│   ├── Step: checkout
│   └── Step: lint
│
└── Job "build" (needs: [test, lint]) ───► Runner C (waits for A and B)
    ├── Step: checkout
    └── Step: npm run build
```

## Commented anatomy of a CI workflow

```yaml
name: CI
```

Friendly name that appears in the "Actions" tab on GitHub. You can have spaces, emojis (if you want). If omitted, GitHub uses the file name.

```yaml
on:
  push:
    branches: [main]
  pull_request:
```

**Triggers** — events that trigger the workflow. See dedicated section. Here: it runs on push to main and on any pull request.

```yaml
permissions:
  contents: read
```

**`GITHUB_TOKEN` Permissions**. By default, GitHub gives a broad set. Restricting is good practice — workflow that only runs tests does not need to write anything. See `references/pipeline-security.md`.

```yaml
concurrency:
  group: ci-${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: ${{ github.event_name == 'pull_request' }}
```

**Concurrency control** — avoids simultaneous workflows for the same PR/branch. See `references/performance-and-reuse.md`.

```yaml
jobs:
  test:
    runs-on: ubuntu-latest
```

Start of job `test`. `ubuntu-latest` indicates the runner.

```yaml
    steps:
      - uses: actions/checkout@v4
```

**Action** `actions/checkout@v4`. Clones the repo in the runner. By default, it checks out the commit that triggered the workflow.

`@v4` is a **tag** — pointer to a commit. More about pinning in `references/pipeline-security.md`.

```yaml
      - uses: actions/setup-node@v4
        with:
          node-version: "20"
          cache: npm
```

Action `setup-node`. Install Node.js 20 and configure automatic caching for `npm`.

`with:` passes parameters to the action — names and types defined by the action itself.

```yaml
      - run: npm ci
```

Step `run` — shell command. Runs `npm ci` on the runner.

```yaml
      - run: npm test
        env:
          NODE_ENV: test
```

Another `run`, with environment variable injected via `env:` (step scope).

`env:` can also be declared at the job or workflow level (larger scope).

### Other things that may appear

```yaml
      - name: Build artifacts
        run: |
          npm run build
          tar czf dist.tar.gz dist/
```

`name:` is readable label (appears in logs). `|` allows multi-line shell.

```yaml
      - if: failure()
        run: cat error.log
```

`if:` conditionally controls. `failure()` is a built-in function that returns true if any previous step failed.

```yaml
      - id: meta
        run: echo "tag=v$(date +%s)" >> $GITHUB_OUTPUT
```

`id:` allows other steps to reference this one. `$GITHUB_OUTPUT` is a special file — writing `name=value` there exposes it as step output.

## Events: what makes a workflow trigger

GitHub Actions supports dozens of events. The ones you use 90% of the time:

### `push`

Fires when someone pushes.

```yaml
on:
  push:
    branches: [main, develop]
    paths-ignore: ["**.md", "docs/**"]
    tags: ["v*"]
```

- `branches:` — only push to these branches triggers
- `paths-ignore:` — ignores pushes that **only** change these paths (CI runs? no)
- `tags: ["v*"]` — also fires when tag is created with name starting with `v`

### `pull_request`

Fires when PR is opened/updated/synced.

```yaml
on:
  pull_request:
    types: [opened, synchronize, reopened]
    branches: [main]
```

By default, `types` includes these three. Synchronize = new push in PR.

**Important:** workflows in PRs coming from **forks** run in a restricted context — without access to secrets, with `GITHUB_TOKEN` only read-only. This is for security (fork PR may have malicious code).

### `workflow_dispatch`

Allows you to trigger manually via the GitHub UI.

```yaml
on:
  workflow_dispatch:
    inputs:
      environment:
        description: 'Deployment environment'
        required: true
        type: choice
        options: [staging, prod]
      version:
        description: 'Version to deploy'
        required: true
        type: string
```

GitHub UI shows form to fill in the inputs. Useful for manual deployments with human gate.

### `schedule`

Runs on cron schedule.

```yaml
on:
  schedule:
    - cron: "0 3 * * *"   # 03:00 UTC every day
    - cron: "0 9 * * 1"   # 09:00 UTC every Monday
```

**Important:** schedule uses UTC. Forgetting this and dialing "9am" thinking about local time is a common mistake.

Schedules in repos with no activity in the last 60 days are paused — GitHub does not run. Push a branch to reactivate.

### `workflow_call`

Another workflow calls this — used for reusable workflows. See `references/performance-and-reuse.md`.

### `pull_request_target` (careful!)

Dangerous variant of `pull_request`. Runs in the context of the **repo base** (with secrets), but can receive fork code. CER risk. See `references/pipeline-security.md`.

### Multiple events

You can combine:

```yaml
on:
  push:
    branches: [main]
  pull_request:
  schedule:
    - cron: "0 3 * * *"
  workflow_dispatch:
```

Same workflow triggers in anyone.

## Context and expressions: `${{ ... }}` deciphered

`${{ ... }}` is the expression syntax for GitHub Actions. Allows you to access context and perform operations.

### Available contexts

| Context | What's in it |
|---|---|
| `github` | Event info (sha, ref, actor, event_name, repository) |
| `env` | Environment variables |
| `secrets` | Secrets from repo/org/environment |
| `vars` | Repo/org variables (non-secret) |
| `runner` | Runner info (os, arch, temp) |
| `steps` | Outputs from previous steps in the same job |
| `needs` | Dependent job outputs |
| `inputs` | Workflow_dispatch or workflow_call inputs |
| `matrix` | Current value of matrix strategy |

### Common cases

```yaml
# Current branch
${{ github.ref }}                    # refs/heads/main, refs/pull/42/merge
${{ github.ref_name }}               # main (clean)

# Who triggered it
${{ github.actor }}                  # username

# commit SHA
${{ github.sha }}                    # abc123def...

# Event type
${{ github.event_name }}             # push, pull_request, etc

# Access a secret
${{ secrets.NPM_TOKEN }}

# Previous step output
${{ steps.meta.outputs.tag }}

# Previous job output
${{ needs.build.outputs.image_tag }}
```

### Expressions with logic

```yaml
# Boolean
if: github.ref == 'refs/heads/main'
if: github.event_name == 'pull_request'
if: ${{ !cancelled() }}

# Combination
if: github.ref == 'refs/heads/main' && github.event_name == 'push'

# Built-in functions
${{ contains(github.event.head_commit.message, '[skip ci]') }}
${{ startsWith(github.ref, 'refs/tags/') }}
${{ format('v{0}.{1}', steps.major.outputs.value, steps.minor.outputs.value) }}
${{ toJSON(github.event) }}
${{ fromJSON(steps.api.outputs.response).data }}
```

### Status functions (useful in `if:`)

| Function | When to use |
|---|---|
| `success()` | Previous step passed (default in steps; explicit in jobs) |
| `failure()` | Any previous step failed — useful for cleanup, notification |
| `always()` | Always runs — useful for uploading logs (but be careful with deploy) |
| `cancelled()` | Workflow has been canceled |

```yaml
- name: Upload logs
  if: always()                # even if it fails
  uses: actions/upload-artifact@v4
  with:
    name: logs
    path: logs/
```

### Gotcha: `${{ }}` on `run`

In simple strings, expressions work. In `run`, be careful with **shell injection**:

```yaml
# BAD — user can inject shell command via PR title
- run: echo "Title: ${{ github.event.pull_request.title }}"
```

If someone opens PR with title `"; rm -rf $HOME; "`, the shell tries to execute.

```yaml
# SAFE — use environment variable
- run: echo "Title: $TITLE"
  env:
    TITLE: ${{ github.event.pull_request.title }}
```

The difference: `${{ }}` is interpolated by GitHub **before** shell ver. Environment variable passes the value without interpreting it as code.

## Parallel vs sequential jobs with `needs`

By default, jobs from the same workflow run **in parallel** — each in its own runner.

```yaml
jobs:
  lint:
    runs-on: ubuntu-latest
    steps: [...]

  test:
    runs-on: ubuntu-latest
    steps: [...]

  build:
    runs-on: ubuntu-latest
    steps: [...]
```

The three go up at the same time. Total: longest time.

### When you need order

```yaml
jobs:
  lint:
    runs-on: ubuntu-latest
    steps: [...]

  test:
    runs-on: ubuntu-latest
    steps: [...]

  build:
    needs: [lint, test]    # ← wait for lint and test to pass
    runs-on: ubuntu-latest
    steps: [...]
```

`build` only starts when `lint` AND `test` finish (and both successfully).

### Typical CI pattern

```yaml
jobs:
  lint:        # fast (~30s)
    # ...

  test:        # medium (~3min)
    # ...

  build:       # demorado (~5min)
    needs: [lint, test]
    # ...

  deploy:      # production
    needs: build
    if: github.ref == 'refs/heads/main'
    # ...
```

Lint and test run in parallel — fast feedback. Build expects both. Deploy only in main.

### Continue even if previous ones fail

```yaml
jobs:
  notify:
    needs: [test]
    if: ${{ always() }}    # runs even if tests fail
    # ...
```

Useful for notifications, cleanup, uploading debug artifacts.

### Anti-pattern: serial no need

```yaml
jobs:
  step1:
    # ...
  step2:
    needs: step1
    # ...
  step3:
    needs: step2
    # ...
```

If they **don't actually depend** (they don't share artifacts, they don't validate the same thing), you are paying serial time for no reason. Slow CI discourages CI.

## Outputs between jobs

Jobs on separate runners do not share filesystem. To pass data:

### Declared outputs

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

Step `meta` writes to `$GITHUB_OUTPUT`. Job `version` declares this as output. Job `publish` consumes via `needs.version.outputs.tag`.

### Anti-pattern: `::set-output::` (legacy)

Before there was `echo "::set-output name=foo::value"`. It was discontinued in 2022 for safety reasons (injection via value). Use `>> $GITHUB_OUTPUT`.

### Artifacts for archives

Outputs are for short strings. For files:

```yaml
jobs:
  build:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/upload-artifact@v4
        with:
          name: dist
          path: dist/

  deploy:
    needs: build
    runs-on: ubuntu-latest
    steps:
      - uses: actions/download-artifact@v4
        with:
          name: dist
          path: dist/
      - run: ls dist/
```

Artifacts persist between jobs and are available in the run for manual download as well.

## Common beginner mistakes

### "I put the workflow in `.github/workflow/` (without 's') and it doesn't run"

Directory needs to be exactly `.github/workflows/` (plural). GitHub doesn't warn you anything when the directory is wrong.

### "YAML syntax broke"

Common mistakes:
- Inconsistent indentation (2 spaces vs 4)
- `tab` instead of spaces
- `:` forgotten after `name`, `runs-on`
- String with internal `:` without quotes

Use yamllint or editor plugin before committing.

### "Workflow does not run even when pushing to the right branch"

Check:
- File is in `.github/workflows/*.yml` (not `.yaml.txt`, not elsewhere)
- Valid YAML syntax (an error will appear in the Actions tab)
- `on:` actually covers the event (maybe you just did a merge without a push?)
- Branch has the file (did you commit it to another branch?)

### "Variables do not pass between steps"

Each step runs in a **different** shell (same runner, separate processes). `export FOO=bar` in one step does not persist to the next. Use:

```yaml
- run: echo "FOO=bar" >> $GITHUB_ENV
- run: echo "$FOO"   # works — $GITHUB_ENV is read by the runner
```

`$GITHUB_ENV` is a special file that the runner reads between steps.

### "I want to use `${{ secrets.X }}` but it is `null`"

- Secret must exist in the repo (Settings → Secrets and variables → Actions)
- In fork PR, secrets are **not** available (protection)
- Workflows in forks run with `GITHUB_TOKEN` read-only

### "Job ran but didn't do anything"

Probably every step had `if:` that didn't respond. Use `name:` on each step and read the logs — they will show "skipped" or similar.

### "`pull_request` workflow ran in fork but has no secrets"

By design (protection against RCE). For workflows that need secrets in PR, consider:
- Move to `pull_request_target` with caution (see security)
- Ask contributor to merge via internal branch instead of fork
- Move logic that needs secret to job that runs only after merging into main

### "Cron schedule became a bit random, it didn't run at the right time"

GitHub schedules are "best effort" — during high load, they can delay 5-10min. Schedule is not a guarantee of punctuality. For exact cron, use external tool.

---

**Principle that sums it all up:** Workflow is an event-triggered state machine. Workflow → jobs (parallel, in separate runners) → steps (sequential, in the same runner). Context and expressions are "how the workflow sees the world". Well designed, it gives you quick feedback and automatic actions; poorly designed, it becomes a slow bottleneck that no one understands.
