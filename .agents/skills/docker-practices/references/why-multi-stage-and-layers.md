# Why multi-stage and layering

> **When to read:** when writing a Dockerfile from scratch, when trying to understand why a build is slow or an image is huge, when reviewing someone else's Dockerfile and something "looks bad but you can't explain why".

## Index

1. [The mental model: image as a stack of layers](#the-mental-model-image-as-a-stack-of-layers)
2. [Cache: Why Instruction Order Matters](#cache-why-instruction-order-matters)
3. [The problem that multi-stage solves](#the-problem-that-multi-stage-solves)
4. [Stage architecture: deciding on the design](#stage-architecture-deciding-on-the-design)
5. [Commented anatomy of a multi-stage Dockerfile](#commented-anatomy-of-a-multi-stage-dockerfile)
6. [Common beginner mistakes](#common-beginner-mistakes)

---

## The mental model: image as a stack of layers

A Docker image is not "one big file with everything inside". It's **a stack of stacked read-only layers** — each Dockerfile instruction that changes the filesystem (`RUN`, `COPY`, `ADD`) creates a new layer.

Think of overhead projector transparencies: each one carries a piece of the final image, and what you "see" is the sum of them all stacked together.

Why does this matter?

- **Reuse between builds.** If the layer already exists in the local cache (or in the registry, with BuildKit), Docker skips execution and uses the ready-made layer. Builds that used to take 5 minutes now take 5 seconds.
- **Reuse between images.** If you have 10 images that come from the same `FROM node:20-slim`, this layer is downloaded only once, even if each image uses it.
- **You cannot "delete" it from history.** If a previous layer copied a secret, it remains there in the history even if the next layer deletes it. That's why `ARG SECRET=...` is prohibited in builds.

```
┌─────────────────────────────┐
│ Camada N: CMD ["node"...]   │  ← topo (sua app)
├─────────────────────────────┤
│ Camada N-1: COPY dist/      │
├─────────────────────────────┤
│ Camada N-2: RUN npm ci      │
├─────────────────────────────┤
│ Camada N-3: COPY package*   │
├─────────────────────────────┤
│ Camada base: node:20-slim   │  ← FROM
└─────────────────────────────┘
```

## Cache: Why Instruction Order Matters

The fundamental rule of Docker caching:

> When a layer is invalidated, **all layers above it** are also invalidated.

This is cascading. It's not "Docker only recompiles what changed" — it's "any change to a layer forces you to redo everything from there onwards".

### Example: the classic sin

```dockerfile
FROM node:20-slim
WORKDIR /app
COPY . .             # ← any change to any file invalidates here
RUN npm ci           # ← then npm ci runs AGAIN every time
RUN npm run build
CMD ["node", "dist/index.js"]
```

You change a comma in `README.md`. The `COPY . .` cache is invalidated. The `npm ci` runs again. The build takes 3 minutes. It is repeated with each commit.

### The correct version

```dockerfile
FROM node:20-slim
WORKDIR /app
COPY package*.json ./   # ← changes only when dependencies change
RUN npm ci              # ← curly if package*.json has not changed
COPY . .                # ← this layer invalidates with any change...
RUN npm run build       # ← ...but npm ci has passed
CMD ["node", "dist/index.js"]
```

Now `npm ci` only runs when `package.json` or `package-lock.json` changes. In everyday life, this means builds in seconds rather than minutes.

### The heuristic that applies to any language

> **Things that change little go first. Things that change a lot go last.**

| Position in Dockerfile | What puts | Change frequency |
| --- | --- | --- |
| Top (next to FROM) | System packages, build tools | Monthly/rare |
| Middle | Dependency manifests (`package.json`, `requirements.txt`, `go.sum`) | With each new lib |
| Mid-low | Installation of dependencies (`npm ci`, `pip install`, `go mod download`) | Along with manifesto |
| Bass | Source code (`COPY . .`) | With each commit |
| Final | Code build (`npm run build`) | With each commit |

## The problem that multi-stage solves

Before multi-stage builds (introduced in Docker 17.05 in 2017), you had two bad options:

**Option A — just one image, with everything inside:**

```dockerfile
FROM node:20
WORKDIR /app
COPY package*.json ./
RUN npm ci                     # instala TUDO, inclusive devDependencies
COPY . .
RUN npm run build
CMD ["node", "dist/index.js"]
```

Result: final image with entire `node_modules` (including TypeScript, ESLint, Jest), source code, build tools. Final size: 1.5 GB. In production, you are loading the compiler to run what could just be `node dist/index.js`.

**Option B — two Dockerfiles, scripts pasting the two:**

You built an image, copied the result outside with `docker cp`, and copied it inside another, leaner image. Fragile, difficult to reproduce, indecent in CI.

**Multi-stage is the elegant solution:**

> Use different stages in the SAME Dockerfile. One to build, one to run. Copy only what is necessary between them.

```dockerfile
# Stage 1 — builder. It can have everything: compilers, devDeps, tools.
FROM node:20-slim AS builder
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

# Stage 2 — runtime. Just what you need to run.
FROM node:20-slim AS runtime
WORKDIR /app
COPY --from=builder /app/dist ./dist
COPY --from=builder /app/node_modules ./node_modules
COPY package*.json ./
USER node
CMD ["node", "dist/index.js"]
```

The **final** image is just the `runtime` stage. The `builder` stage is thrown away — you don't pay the price for it in production.

Typical result: final image drops from 1.5 GB to 200 MB. In some cases (Go, Rust with distroless), it drops to 20 MB.

### What do you really gain from multi-stage

| Gain | Why |
| --- | --- |
| **Smaller image** | DevDeps, compilers and source code are in the discarded stage |
| **Safer** | Less software = fewer CVEs. No `gcc` in production, no `npm` for an attacker to use |
| **Faster pull** | Kubernetes pods scale faster. Smaller Lambda cold start |
| **Separation of responsibilities** | Each stage has a clear purpose |

## Stage architecture: deciding on the design

Knowing *how* multi-stage works doesn't answer the practical questions: do I need this in my project? how many stages? What do I copy from one to the other? There are three independent decisions.

### Eixo 1 — vale a pena aqui?

The gain of multi-stage does not depend on the language, but on **how much the final artifact differs from what was needed to produce it**. Where this distance is large, the gain is large.

| Nature of the artifact | OK? | Gain and why |
| --- | --- | --- |
| Compiled (Go, Rust, C#, Java) | Mandatory | Huge. The binary doesn't need anything from the toolchain — runtime can be distroless or even `scratch`. 1GB → 20MB |
| Transpiled (TS, bundlers, Sass) | Mandatory | Big. Exit the entire toolchain and devDependencies; here is `dist/` |
| Interpreted with C extensions (`psycopg2`, `node-gyp`, `nokogiri`) | Yes | Average. `build-essential` comes out, here is the code. The economy is the compiler, not the application |
| Purely interpreted (pure Python, PHP) | Optional | Small. It only avoids pip/composer caching. Single-stage over slim base is honest here |
| Static assets → nginx | Mandatory | The classic case: Node builds, nginx serves. Zero Node in the final image |

The C extension line has its own trap: the `.so` compiled in the builder are only loaded at runtime if **both stages use the same libc**. Compiling on a `python:3.12-slim` (glibc) and copying to a `python:3.12-alpine` (musl) produces a `ImportError` at runtime that does not appear in the build. See `choosing-a-base-image.md`.

### Eixo 2 — quantos stages?

**Two (builder + runtime) is the default.** It solves the central problem and is what most projects need. Don't invent a third one without being able to name the problem it solves.

**Three (deps + build + runtime)** when dependencies and code change at different rates:

```dockerfile
# Stage 1 — dependencies only. Changes when package.json changes: rarely.
FROM node:20.11.1-slim AS deps
WORKDIR /app
COPY package*.json ./
RUN npm ci

# Stage 2 — build. Muda a cada commit: o tempo todo.
FROM node:20.11.1-slim AS build
WORKDIR /app
COPY --from=deps /app/node_modules ./node_modules
COPY . .
RUN npm run build

# Stage 3 — runtime. Just the result.
FROM node:20.11.1-slim AS runtime
WORKDIR /app
COPY --from=deps /app/node_modules ./node_modules
COPY --from=build /app/dist ./dist
USER node
CMD ["node", "dist/index.js"]
```

The gain is cache: with `npm ci` isolated in a stage that only depends on `package*.json`, changing source code does not touch the `deps` stage. In two stages you get almost the same order of instructions — the difference appears when more than one stage consumes the same dependencies, as above.

**Extra stages** (`lint`, `docs`) are only justified when something external consumes them via `--target`:

```bash
docker build --target lint .
```

If no one calls this target, the stage is dead weight: more Dockerfile to read, more stuff to keep out of date. An unconsumed stage is a comment that pretends to be code.

Each stage costs readability. The question is always: *what concrete problem does this stage solve?*

### Axis 3 — what crosses `COPY --from`

Just the artifact and runtime dependencies. Never the entire build directory:

```dockerfile
# Bad — brings back everything that multi-stage had discarded
COPY --from=builder /app /app

# Well — just what runs
COPY --from=builder /app/dist ./dist
COPY --from=builder /app/node_modules ./node_modules
```

The first is the most frustrating multi-stage error: the Dockerfile *looks* correct — it has two stages, it has `COPY --from` — and the final image is still huge, because a generic `COPY` undid all the work.

### The stopping heuristic

> If the final stage contains something you wouldn't run in production — compiler, package manager, test suite, compiled language source code — it's missing a stage. If you can't explain why a file is in the final image, it shouldn't be.

It's the same question that level 3 of the `quality-validation.md` gate asks automatically.

## Commented anatomy of a multi-stage Dockerfile

Let's read an actual Dockerfile line by line. Node.js + TypeScript app.

```dockerfile
# syntax=docker/dockerfile:1.7
```

Enables modern BuildKit features (cache mounts, secrets, multiple platforms). It is good practice to always put it on.

```dockerfile
FROM node:20.11.1-slim AS builder
```

- `node:20.11.1-slim` — pinned version (not `20`, not `latest`). Reproduce the build in 6 months.
- `slim` — variant based on Debian slim. Smaller than the default, other than `alpine` (which is incompatible with some Node libs due to using musl).
- `AS builder` — names the stage. We will reference it later.

```dockerfile
WORKDIR /app
```

Sets the working directory. Equivalent to `mkdir -p /app && cd /app`. From now on, all relative paths are from `/app`.

```dockerfile
COPY package*.json ./
```

Copy only the manifests. **Before** the code. Because of cascaded caching.

```dockerfile
RUN npm ci
```

`npm ci` (not `npm install`) — installs exactly what is in `package-lock.json`. Deterministic. Fails if the lock is out of date. Perfect for builds.

```dockerfile
COPY . .
RUN npm run build
```

Now, copy the rest and run the build. If only the code changed, the previous layers are cached.

```dockerfile
FROM node:20.11.1-slim AS runtime
```

The final stage begins. Same base as the builder (consistency), but it will contain different things.

```dockerfile
WORKDIR /app
COPY --from=builder /app/dist ./dist
COPY --from=builder /app/node_modules ./node_modules
COPY package*.json ./
```

`--from=builder` — copy of stage `builder`. Get only what you need to run:

- `dist/` — compiled code
- `node_modules/` — dependencies (we could refine with `npm ci --omit=dev`, but let's keep it simple)
- `package*.json` — for the Node to find `main` and metadata

Note that **no `.ts` file, no eslint/jest config, no README** made it into the final image.

```dockerfile
USER node
```

Switches to the non-root user `node`, which already exists in the official image. Never run as root at runtime.

```dockerfile
CMD ["node", "dist/index.js"]
```

Form exec (array), not form shell. It guarantees that signals (SIGTERM in `kubectl delete pod`) reach the Node process directly, and it can perform a graceful shutdown.

## Common beginner mistakes

### "Why is my Python image 1.5 GB?"

You probably used `FROM python:3.12` (the default, based on full Debian) and didn't do multi-stage. The default image comes with gcc, build-essential, headers — everything to compile packages that require a C extension. In production, you don't compile anything.

Solution: `python:3.12-slim` for runtime, and use `python:3.12` (full) only in the builder stage if you need compilation.

### "I changed one line of code and the build took 5 minutes"

You have `COPY . .` before `RUN npm ci` (or equivalent). Cascading cache invalidates everything with every commit.

### "I added `RUN apt-get install` and the image became huge"

You forgot to clear apt cache on the same layer:

```dockerfile
# Bad — apt cache is written to the layer
RUN apt-get update && apt-get install -y curl

# Good — cache does not persist
RUN apt-get update && \
    apt-get install -y --no-install-recommends curl ca-certificates && \
    rm -rf /var/lib/apt/lists/*
```

Why `&&` instead of separate `RUN`? Because each `RUN` creates a layer. If you do `RUN apt-get update` on one layer and `RUN rm -rf ...` on another, the apt cache has already been written to the previous layer — deleting it later does not reduce the size.

### "Coloquei meu .env no Dockerfile e funcionou"

It worked in dev. In production, you just save your credentials to the image, which goes to a registry, which may be public, which certainly has more people with read access than you imagine. Use variables at runtime (`docker run -e`, `env_file:` in Compose, Secret in K8s) — never in build.

### "Why doesn't `CMD bash -c 'node app.js'` receive SIGTERM?"

Shell shape becomes `/bin/sh -c "bash -c 'node app.js'"`. The shell is PID 1, not the Node. When the orchestrator sends SIGTERM, the shell receives it and ignores it. Use exec form: `CMD ["node", "app.js"]`.

---

**Principle that unites everything:** the Dockerfile is not just an installation script. It's the specification of an image that will run in production, be pulled hundreds of times a day, and perhaps be audited. Each decision (layer order, multi-stage, `USER`, exec form) has an observable practical reason.
