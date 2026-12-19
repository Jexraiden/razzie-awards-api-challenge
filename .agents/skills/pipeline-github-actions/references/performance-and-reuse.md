# Performance and reuse

> **When to read:** when your CI goes beyond 5 minutes and it hurts with each commit, when you are copying the same 8 steps in 4 workflows, when a new push in the PR does not cancel the previous one, when you need to run the same test on multiple versions/OSes.

## Index

1. [Why Fast CI Matters](#why-fast-ci-matters)
2. [Cache: the number 1 gain](#cache-the-number-1-gain)
3. [Concurrency: canceling old runs without killing production](#concurrency-canceling-old-runs-without-killing-production)
4. [Matrix strategy: testing on N variations](#matrix-strategy-testing-on-n-variations)
5. [Reusable workflows: copy 8 steps never again](#reusable-workflows-copy-8-steps-never-again)
6. [Composite actions: lightweight, without new jobs](#composite-actions-lightweight-without-new-jobs)
7. [When to use each one: reusable workflow vs composite action](#when-to-use-each-one-reusable-workflow-vs-composite-action)
8. [Common beginner mistakes](#common-beginner-mistakes)

---

## Why Fast CI Matters

Slow CI discourages CI. When the pipeline takes 25 minutes:

- Devs make `--no-verify` to skip local hooks
- PR remains open waiting for testing, context is lost
- Code review is done without seeing test results
- When something breaks, it takes a long time for feedback
- Confidence in CI drops — "ah, it must be flaky"

CI of 3-5 minutes for PR is a reasonable target. Above 10, become a priority. Above 20 is a serious problem.

## Cache: the number 1 gain

Most CI time is spent:
1. Downloading dependencies (`npm ci`, `pip install`, `cargo build`)
2. Compiling code

Both are repetitive — same dependencies, same builds between runs. Cache speeds up drastically.

### Setup actions with built-in cache

For most languages, use the official cached setup action:

```yaml
- uses: actions/setup-node@v4
  with:
    node-version: "20"
    cache: npm                     # automatic caching for npm
    cache-dependency-path: package-lock.json
```

This already takes care of the cache. Wheel `npm ci` only downloads what has changed. In typical projects: 2min → 20s.

Equivalent for other languages:

| Action | Language | Caches |
|---|---|---|
| `actions/setup-node@v4` | Node | `npm`, `yarn`, `pnpm` |
| `actions/setup-python@v5` | Python | `pip`, `pipenv`, `poetry` |
| `actions/setup-go@v5` | Go | modules + build cache |
| `actions/setup-java@v4` | Java | Maven, Gradle, sbt |
| `actions/setup-dotnet@v4` | .NET | NuGet (needs to configure) |

### `actions/cache` for custom cases

When official setup does not cover your scenario (position, custom build artifacts):

```yaml
- uses: actions/cache@v4
  with:
    path: ~/.cargo
    key: ${{ runner.os }}-cargo-${{ hashFiles('**/Cargo.lock') }}
    restore-keys: |
      ${{ runner.os }}-cargo-
```

Key Anatomy:

- `${{ runner.os }}` — does not mix Linux cache with macOS
- `cargo` — namespace to avoid collision with other caches
- `${{ hashFiles('**/Cargo.lock') }}` — hash of the lock file. **When lock changes, key changes, cache is "lost"** — force refresh.

### `restore-keys`: partial hits

`key:` must hit **exactly** for full hit. If Cargo.lock changes, key changes, no hit.

`restore-keys:` is fallback prefix:

```yaml
key: linux-cargo-abc123
restore-keys: |
  linux-cargo-
```

If exact key doesn't exist, GitHub looks for some cache starting with `linux-cargo-` — gets the most recent one. You save with partial caching and incremental updates.

### What NOT to curl

- Direct `node_modules` — may contain binaries compiled for a specific arch that does not match runner
- Mutable directories (`/tmp`, generic `~/.cache`) — unpredictable invalidation
- Build small artifacts — cache overhead > benefit

### 10GB limit

Each repo has a cache limit of 10 GB (shared among all caches). When full, GitHub eliminates the least used ones. If your caches exceed 10 GB, consider lower granularity.

### Typical gain

Workflow with setup-node@cache + restore-keys configured:

| Scenario | No cache | With cache |
|---|---|---|
| Build full after lock change | 4 min | 4 min |
| Build after code-only change | 4 min | **30s** |
| Build after no changes | 4 min | 30s |

In CI running 50x a day, hours are saved.

## Concurrency: canceling old runs without killing production

Scenario: You open PR. CI runs. You make 3 more commits to the same PR quickly. Without concurrency, **4 runs run in parallel**, wasting runner minutes for nothing — only the last one matters.

### Basic solution

```yaml
concurrency:
  group: ${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: true
```

`group:` defines the "bucket" — runs with the same group are managed together. Here: by workflow + branch.

`cancel-in-progress: true` — when a new run starts, it cancels the old ones in the same group.

Result: you push commits, only the last one finishes. The previous ones are aborted.

### The danger: canceling deployment in production

```yaml
on:
  push:
    branches: [main]

concurrency:
  group: ${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: true     # ❌ — cancel deployment in production!
```

Bad scenario:
1. Push in main triggers deploy in production.
2. Deploy starts (pulls image, updates service).
3. Another push on main triggers workflow.
4. Cancel the deployment in the middle. Intermediate state in production.

### Solution: cancel only in PR

```yaml
concurrency:
  group: ${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: ${{ github.event_name == 'pull_request' }}
```

In PR it cancels; in push to main, no. Push in main is queued — second run starts when the first one finishes.

### Concurrency per job

For specific cases (e.g. deploy), you can declare in the job:

```yaml
jobs:
  deploy:
    concurrency:
      group: production-deploy
      cancel-in-progress: false    # never cancel; always queue
    runs-on: ubuntu-latest
    # ...
```

Even with a push to main quickly, deploys are queued one after the other — never in parallel.

### Recommended pattern

```yaml
# Normal CI workflow (test, lint, build)
concurrency:
  group: ${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: ${{ github.event_name == 'pull_request' }}

# Deployment workflow
concurrency:
  group: deploy-${{ github.event.inputs.environment || 'production' }}
  cancel-in-progress: false
```

CI cancels on PR. Deploy never cancels.

## Matrix strategy: testing on N variations

When the same test needs to run on multiple versions, OSes, configurations:

```yaml
jobs:
  test:
    strategy:
      matrix:
        node: ["18", "20", "22"]
        os: [ubuntu-latest, windows-latest, macos-latest]
    runs-on: ${{ matrix.os }}
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with:
          node-version: ${{ matrix.node }}
      - run: npm ci
      - run: npm test
```

Runs 3 × 3 = 9 jobs in parallel. Each independent combination.

### `fail-fast` — abort everything on first fail?

By default, GitHub aborts all jobs in the matrix when one fails (`fail-fast: true`). Useful for quick feedback.

But if every combination is informative, you want to see everything:

```yaml
strategy:
  fail-fast: false   # even if one fails, the others continue
  matrix:
    node: ["18", "20", "22"]
```

Trade-off: more runner usage, more info.

### `include` and `exclude` for surgical combinations

```yaml
strategy:
  matrix:
    node: ["18", "20", "22"]
    os: [ubuntu-latest, windows-latest]
    exclude:
      - os: windows-latest
        node: "18"        # node 18 + windows does not test
    include:
      - os: macos-latest
        node: "20"        # adds a single extra job
```

`exclude` removes specific combinations (e.g. combination that doesn't work or doesn't matter).
`include` adds combinations that are not part of the Cartesian product.

### Limit of 256 jobs

Matrix has a limit of 256 jobs per run. If you have `5 versions × 3 OSes × 5 databases × 4 caches = 300`, it will fail. Reduce or separate into workflows.

### When NOT to use matrix

- Combinations that are not really "same test across variants" (use separate jobs)
- When you would only run the variants in scheduled jobs, not in the entire PR (separate — don't pollute PR with 20 jobs)

### Useful pattern: matrix for nightly

```yaml
on:
  pull_request:
  schedule:
    - cron: "0 3 * * *"

jobs:
  test:
    strategy:
      fail-fast: false
      matrix:
        # PRs test only on ubuntu+latest
        # Nightly tests the full matrix
        node: ${{ github.event_name == 'schedule' && fromJSON('["18","20","22"]') || fromJSON('["20"]') }}
        os: ${{ github.event_name == 'schedule' && fromJSON('["ubuntu-latest","windows-latest","macos-latest"]') || fromJSON('["ubuntu-latest"]') }}
    runs-on: ${{ matrix.os }}
    steps: [...]
```

PR runs 1 job (fast). Nightly runs 9. You have coverage without punishing PRs.

## Reusable workflows: copy 8 steps never again

Scenario: 5 microservices in the same repo (monorepo). Each has almost identical CI workflow — checkout, setup-node, npm ci, lint, test, build. 8 steps × 5 = 40 duplicate steps. Changing one means updating in 5 places.

**Reusable workflow** solves it.

### Defining

```yaml
# .github/workflows/node-ci.yml
name: Node CI Reusable

on:
  workflow_call:
    inputs:
      node-version:
        type: string
        default: "20"
      working-directory:
        type: string
        required: true
    secrets:
      NPM_TOKEN:
        required: false

jobs:
  ci:
    runs-on: ubuntu-latest
    defaults:
      run:
        working-directory: ${{ inputs.working-directory }}
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with:
          node-version: ${{ inputs.node-version }}
          cache: npm
      - run: npm ci
        env:
          NPM_TOKEN: ${{ secrets.NPM_TOKEN }}
      - run: npm run lint
      - run: npm test
      - run: npm run build
```

`on: workflow_call` is the special trigger — this workflow only runs when another one calls it.

### Consuming

```yaml
# .github/workflows/services-ci.yml
name: Services CI

on: pull_request

jobs:
  api-ci:
    uses: ./.github/workflows/node-ci.yml      # relative path
    with:
      working-directory: services/api
    secrets:
      NPM_TOKEN: ${{ secrets.NPM_TOKEN }}

  worker-ci:
    uses: ./.github/workflows/node-ci.yml
    with:
      working-directory: services/worker
    secrets:
      NPM_TOKEN: ${{ secrets.NPM_TOKEN }}

  scheduler-ci:
    uses: ./.github/workflows/node-ci.yml
    with:
      working-directory: services/scheduler
    secrets:
      NPM_TOKEN: ${{ secrets.NPM_TOKEN }}
```

Changing the sequence of steps = changing in 1 place.

### Reusable workflow between repos

```yaml
jobs:
  ci:
    uses: myorg/shared-workflows/.github/workflows/node-ci.yml@v1.2.0
    with:
      working-directory: .
```

Allows entire organization to share workflows. Versioned by tag/SHA.

### Important limits

- Reusable workflow is **an entire job** — cannot be used as a step
- You must have at least one job
- Can have multiple jobs, but they all run when called
- Nesting: maximum 4 call levels
- 20 calls maximum per workflow

## Composite actions: lightweight, without new jobs

When you have **a sequence of steps** that repeats itself, but within the same job — composite action is lighter than reusable workflow.

### Defining

```yaml
# .github/actions/setup-node-project/action.yml
name: Setup Node Project
description: Checkout, install Node, install deps, with caching

inputs:
  node-version:
    description: Node version
    required: false
    default: "20"

runs:
  using: composite
  steps:
    - uses: actions/setup-node@v4
      with:
        node-version: ${{ inputs.node-version }}
        cache: npm

    - run: npm ci
      shell: bash      # ESSENTIAL — composite actions require explicit shell
```

### Using

```yaml
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: ./.github/actions/setup-node-project   # relative path
        with:
          node-version: "20"
      - run: npm test                                 # after setup
```

Composite action becomes "one step" from the point of view of the consumer workflow — but internally there are several steps.

### Advantages over reusable workflow

- **Runs on the same runner** — no overhead of starting a new runner
- **Shares filesystem** with other job steps — can precede and follow consumer-specific steps
- **Lighter** — useful for "5 common steps that always come together"

## When to use each one: reusable workflow vs composite action

| Appearance | Reusable workflow | Composite action |
|---|---|---|
| **Granularity** | Entire job (several steps, maybe several jobs) | Sequence of steps |
| **Runner** | New runner by call | Same runner as the consumer |
| **Share files with consumers?** | No | Yes |
| **Consumed as** | `uses:` in job | `uses:` in step |
| **Can you have multiple jobs?** | Yes | No |
| **Can you have your own `runs-on:`?** | Yes | No — inherits from the consumer |

### Heuristic

- "The 3 microservices make CI practically the same" → **reusable workflow**
- "Every Node workflow starts with 4 identical steps before the specific one" → **composite action**
- "I want to run a full deploy (build + push + apply)" → **reusable workflow**
- "I want to go through 'login to the registry and build the image'" → **composite action**

### Combine the two

It often makes sense:

```yaml
# Composite action: setup-base
# Reusable workflow: full-ci (which uses setup-base internally)

jobs:
  ci:
    uses: ./.github/workflows/full-ci.yml   # reusable workflow

# full-ci.yml uses a composite action internally:
# steps:
#   - uses: ./.github/actions/setup-base
#   - run: npm test
```

## Common beginner mistakes

### "CI takes 8 minutes in the first run and 8 in the second. Cache is not working."

Check:
- Is `setup-node@v4` with `cache: npm`?
- Does `package-lock.json` really exist? Without it, `cache: npm` has nothing to cache
- In new runs (e.g. first time), the cache is built but not used — second run onwards should catch it

### "Cache hit returns but npm ci still takes too long"

`cache: npm` caches the **download** of packages (`~/.npm`), not `node_modules`. `npm ci` still needs to "install" (extract, link). It's faster than download + install, but not instantaneous.

To cache `node_modules` directly, custom cache + be careful with platform differences.

### "Concurrency canceled my production deployment"

Set to `cancel-in-progress: false` in deployment workflows or to `cancel-in-progress: ${{ github.event_name == 'pull_request' }}`.

### "Matrix has 100 jobs, the company's runner pool is exhausted"

If you use self-hosted runners, a large matrix can saturate. Consider:
- Reduce matrix
- Move full matrix to nightly
- Increase runner pool

### "Reusable workflow does not share cache with calling workflow"

Caches are per repo + key. It works between runs from the same repo, so yes, it should be shared. Check if the key (`hashFiles(...)`) is the same.

### "Composite action `run` did not work — `shell` not defined"

Composite actions require `shell:` in every `run:`:

```yaml
runs:
  using: composite
  steps:
    - run: echo hello
      shell: bash   # ESSENTIAL
```

Without this, action fails when trying to run.

### "I migrated to reusable workflow and secrets don't pass"

In `workflow_call`, secrets have to be declared explicitly:

```yaml
on:
  workflow_call:
    secrets:
      NPM_TOKEN:
        required: true
```

And the consumer explicitly passes:

```yaml
uses: ./.github/workflows/x.yml
secrets:
  NPM_TOKEN: ${{ secrets.NPM_TOKEN }}
```

Alternative: `secrets: inherit` — inherits all secrets from the caller. Convenient but less explicit.

### "Cache key without `hashFiles` — cache never invalidates"

```yaml
key: linux-cargo-cache       # ❌ — always the same; never invalidates
```

If you never update, build takes old artifacts forever. Use `hashFiles` on something that changes when deps change:

```yaml
key: ${{ runner.os }}-cargo-${{ hashFiles('**/Cargo.lock') }}
```

### "Workflow became huge (500 lines), difficult to maintain"

Sign that it's time to break up:
- In jobs with `needs`
- In reusable workflows or composite actions
- In workflows separated by purpose

---

**Principle that sums it all up:** Fast CI is culture — devs trust, make more incremental commits, quality goes up. Cache solves 80% of the time. Concurrency avoids waste. Matrix gives cheap coverage. Reusable workflow + composite action eliminate duplication and centralize evolution. Investing a morning in improving your pipeline saves hours every day, forever.
