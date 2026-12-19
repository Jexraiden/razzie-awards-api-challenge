---
name: docker-practices
description: "Good practices, quality standards and validation for Dockerfile, Docker images and docker-compose. Use this skill whenever you are writing, reviewing, optimizing or validating Dockerfile, .dockerignore, docker-compose.yml, compose.yaml or running docker/docker compose commands — includes multi-stage decisioning, security, layers, healthchecks, networks, volumes, local orchestration for development and a validation gate with hadolint, build and run in compose. Enable even when the user does not explicitly ask for 'best practices' or 'validation', as long as the task involves creating, reviewing or verifying Docker artifacts. The gate runs automatically whenever Docker artifacts are created, changed or reviewed, and delivery ends in a creation and validation report with evidence per level."
---

# Docker Practices

Prescriptive best practice guide for Dockerfile, Docker images and docker-compose. Apply these conventions directly to the code without explaining every decision — the goal is consistency, security, and performance, not teaching concepts.

The document has four parts:

1. **Dockerfile and image** — build and artifact conventions
2. **Security** — what cannot be included in the image
3. **Docker Compose** — local orchestration
4. **Quality validation** — how to verify that the artifact is correct

## When to go deeper

The guides in `references/` delve into the “why” of practices and cover real-world cases. Charge on demand when:

| Scenario | Reference |
| --- | --- |
| Writing Dockerfile from scratch, deciding how many stages to use, or debugging slow build | `references/why-multi-stage-and-layers.md` |
| In doubt between alpine/slim/distroless, or the image was huge, or the "shared library" failed at runtime | `references/choosing-a-base-image.md` |
| Before uploading the image into production for the first time, someone either mentions "scan", "supply chain", "CVE" | `references/container-security.md` |
| Setting up local environment with database/Redis/queue, or `docker compose up` goes up but app doesn't respond | `references/docker-compose-practices.md` |
| Running the validation gate, mounting `.hadolint.yaml`, or the gate failed and it's not clear why | `references/quality-validation.md` |

---

## Part 1 — Dockerfile and image

### Base image

- Use version-specific pinned tags — never `latest` in production
- Prefer slim/alpine/distroless variants when runtime compatible — reduce attack surface and size
- Distroless for static binaries (Go, Rust, Java with jlink) — no shell, no package manager
- Alpine only when C lib (musl vs glibc) is no problem — some Python/Node binaries need glibc

```dockerfile
# Bom — tag pinada e slim
FROM node:20.11.1-slim

# Ruim — latest e base cheia
FROM node:latest
```

### Multi-stage decision

Before writing stages, decide if you need them and how many. Three independent axes.

**Axis 1 — is it worth it?** The gain depends on how much the final artifact differs from what was necessary to produce it.

| Nature of the artifact | Multi-stage | Gain |
| --- | --- | --- |
| Compiled (Go, Rust, C#, Java) | Mandatory | Huge — 1 GB → 20 MB; runtime can be distroless or `scratch` |
| Transpiled (TS, bundlers, Sass) | Mandatory | Big — sai toolchain and devDependencies |
| Interpreted with C extensions (`psycopg2`, `node-gyp`, `nokogiri`) | Yes | Medium — `build-essential` comes out. **Attention:** the stages need the same libc, otherwise the builder's `.so` will not load at runtime |
| Purely interpreted (pure Python, PHP) | Optional | Small — single-stage on slim base is acceptable |
| Static assets → nginx | Mandatory | Node builds, nginx serves |

**Eixo 2 — quantos stages?**

- **2 (builder + runtime)** — default. Don't invent a third one without naming the problem it solves
- **3 (deps + build + runtime)** — when dependencies and code change at different rates; isolating the install gives stable cache
- **Extras (`lint`, `docs`)** — only if something external is consumed via `--target`. Unconsumed stage is dead weight

**Axis 3 — what crosses `COPY --from`?** Only the artifact and runtime dependencies, never the entire build directory.

```dockerfile
# Ruim — desfaz o multi-stage
COPY --from=builder /app /app

# Well — just what runs
COPY --from=builder /app/dist ./dist
```

> **Stopping heuristic:** If the final stage contains something you wouldn't run in production — compiler, package manager, compiled language source code — a stage is missing. If you can't explain why a file is in the final image, it shouldn't be.

### Multi-stage builds

- Separate build and runtime stages — final image loads only what is necessary to run
- Name stages with `AS` to reference in `COPY --from=`
- Final stage should be minimal — no compilers, no dev dependencies

```dockerfile
FROM node:20.11.1-slim AS builder
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM node:20.11.1-slim AS runtime
WORKDIR /app
COPY --from=builder /app/dist ./dist
COPY --from=builder /app/node_modules ./node_modules
COPY package*.json ./
USER node
CMD ["node", "dist/index.js"]
```

### Layer order and cache

- Instructions that change least go first — cache is invalidated in cascade
- Copy dependency manifests before source code, install, then copy the rest
- Group related `RUN` commands with `&&` to reduce layers without sacrificing readability

```dockerfile
# Good — manifests before code
COPY package*.json ./
RUN npm ci
COPY . .

# Bad — any code change reinstalls dependencies
COPY . .
RUN npm ci
```

### .dockerignore

- Always create `.dockerignore` — unnecessary files in build context degrade performance and can leak secrets
- Include: `.git`, `node_modules`, `.env*`, `*.log`, IDE directories, local build artifacts

```
.git
.gitignore
node_modules
npm-debug.log*
.env
.env.*
!.env.example
.vscode
.idea
dist
build
coverage
*.md
```

### HEALTHCHECK

- Set `HEALTHCHECK` for service images — orchestrators use it to route traffic
- Conservative intervals (30s–60s) to avoid pressing the app

```dockerfile
HEALTHCHECK --interval=30s --timeout=3s --start-period=10s --retries=3 \
  CMD curl -fsS http://localhost:3000/health || exit 1
```

### Labels (OCI annotations)

- Add OCI labels for traceability — useful in registries and scanners
- Pass via `ARG` to not pin values ​​to the Dockerfile

```dockerfile
ARG VERSION=dev
ARG COMMIT_SHA=unknown
LABEL org.opencontainers.image.source="https://github.com/org/repo" \
      org.opencontainers.image.version="${VERSION}" \
      org.opencontainers.image.revision="${COMMIT_SHA}" \
      org.opencontainers.image.licenses="MIT"
```

### ENTRYPOINT vs CMD

- `ENTRYPOINT` for the main binary — should not be overwritten casually
- `CMD` for default arguments — easy to override in `docker run`
- Use exec form (`["cmd", "arg"]`), not shell form — ensures that signals (SIGTERM) reach the process

```dockerfile
ENTRYPOINT ["node"]
CMD ["dist/index.js"]
```

### Image size

- Install only what is necessary — avoid runtime debugging tools
- Clear package manager cache on the same layer you installed it on
- `--no-install-recommends` in apt, `--no-cache` in apk
- Check size with `docker images` and `dive` before publishing

```dockerfile
RUN apt-get update && \
    apt-get install -y --no-install-recommends curl ca-certificates && \
    rm -rf /var/lib/apt/lists/*
```

---

## Part 2 — Security

Prescriptive rules below. The "why" behind each one, real incidents and what to do when faced with a scan with 200 CVEs are in `references/container-security.md`.

### Image origin

- Prefer official images or images from trusted suppliers (Microsoft, Bitnami, Chainguard)
- Pinned tag is not just reproducibility, it's security — `latest` means the content of your image changes without you knowing
- In sensitive context, pine by digest: `FROM node:20.11.1-slim@sha256:...`

### Non-root user

- Never run as `root` in runtime — create a dedicated user or use the official runtime user (e.g.: `USER node`)
- Adjust ownership before switching to non-root

```dockerfile
RUN addgroup --system --gid 1001 app && \
    adduser --system --uid 1001 --ingroup app app
COPY --chown=app:app . .
USER app
```

### Secrets

- Never use `ARG` or `ENV` for secrets — they are written to the layers and appear in `docker history`
- Use BuildKit secrets with `--mount=type=secret`
- Runtime variables (bank passwords, tokens) pass via `docker run -e` or secret manager, never via Dockerfile

```dockerfile
# syntax=docker/dockerfile:1.7
RUN --mount=type=secret,id=npm_token \
    NPM_TOKEN=$(cat /run/secrets/npm_token) npm ci
```

### Vulnerability scanning

- Scan the image before publishing (`docker scout cves`, `trivy image`)
- CVE in base image is resolved by updating the base, not patching the app
- Smaller base = fewer CVEs: most of the findings come from system packages that the app never uses

---

## Part 3 — Docker Compose

### Estrutura base

- Use `compose.yaml` as default name (Compose V2) — `docker-compose.yml` still works but is legacy
- Do not declare `version:` — deprecated in Compose V2
- Organize into blocks: `services`, `networks`, `volumes`, `configs`, `secrets`

```yaml
services:
  api:
    build: .
    ports:
      - "3000:3000"
    environment:
      DATABASE_URL: postgres://postgres:postgres@db:5432/app
    depends_on:
      db:
        condition: service_healthy

  db:
    image: postgres:16.2-alpine
    volumes:
      - db-data:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U postgres"]
      interval: 5s
      retries: 10

volumes:
  db-data:
```

### depends_on with healthcheck

- Simple `depends_on` just waits for the container to start — doesn't wait for the service to be ready
- Use `condition: service_healthy` to wait for the healthcheck to pass
- Every service with dependencies must have healthcheck declared

### Healthchecks in services

- Local healthcheck (without depending on external network) — `pg_isready`, `curl localhost`, `redis-cli ping`
- enough `start_period` for the service to go up before the first check starts counting as a failure

```yaml
healthcheck:
  test: ["CMD-SHELL", "pg_isready -U postgres"]
  interval: 5s
  timeout: 3s
  retries: 10
  start_period: 10s
```

### profiles

- Use `profiles` for optional services (observability, seeders, dev tools) that should not be uploaded by default
- Activate with `docker compose --profile <name> up`

```yaml
services:
  app:
    image: myapp

  grafana:
    image: grafana/grafana
    profiles: ["observability"]
```

### Environment variables

- `.env` at root is read automatically — commit `.env.example`, never `.env`
- Use interpolation `${VAR}` with default `${VAR:-default}` and mandatory `${VAR:?message}`
- Service-specific files via `env_file:`

```yaml
services:
  api:
    env_file:
      - .env.local
    environment:
      NODE_ENV: ${NODE_ENV:-development}
      DATABASE_URL: ${DATABASE_URL:?precisa estar definida}
```

### Volumes

- Named volumes for persistent data (banks, queues) — `docker compose down` preserves by default
- Bind mounts for dev code (hot reload) — do not use in production
- `:ro` for volumes that must be read-only
- Postgres 18+: volume in `/var/lib/postgresql`, not in `/var/lib/postgresql/data` — from 18 onwards the official image refuses the old path and enters a restart loop. The examples with Postgres 16 of this skill use the old path, which is valid up to 17

```yaml
services:
  api:
    volumes:
      - ./src:/app/src          # bind mount — hot reload em dev
      - /app/node_modules       # evita sobrescrever node_modules do container
      - configs:/app/configs:ro # named volume read-only
```

### Override pattern

- `compose.yaml` is the base file — describes the common scenario
- `compose.override.yaml` is automatically read and overwritten for dev (exposed ports, bind volumes, debug)
- `compose.prod.yaml` for production, enabled with `-f compose.yaml -f compose.prod.yaml`

```yaml
# compose.yaml
services:
  api:
    image: myapp:${TAG:-latest}

# compose.override.yaml
services:
  api:
    build: .
    volumes:
      - ./src:/app/src
    ports:
      - "9229:9229"  # debug port
```

---

## Part 4 — Quality validation

Checks the **Docker artifact** — build reproduces, image is healthy, application goes up and supports itself. It does not verify the correctness of the code: running the project's test suite is a previous step, involving another responsibility.

**Validation is non-invasive:** does not add service to `compose.yaml`, does not create an override file, does not change anything in the project. Look at the container from the outside.

The entire gate runs under an isolated project name — `PROJ="$(basename "$PWD")-qa"` — which is what makes `down -v` secure.

### When to execute — automatic, without waiting for the order

The gate is **part of the job, not an optional extra**. Fire it on the same turn, without asking first, whenever:

- create or change `Dockerfile`, `.dockerignore`, `compose.yaml` or override file
- the user asking for review of existing Docker artifacts — saying "it's good" without running the gate is guesswork

Validating is not a destructive action: it runs under an isolated project name and drops everything in `trap`. Just interrupt to ask if the gate needs to touch something **outside** of this isolation — stop a dev container, release a busy port, delete a volume that is not validating.

When a level cannot run (daemon unavailable, build requires missing secret, project without `compose.yaml`), **report the level as not running with the reason** and continue with the others. Never mute: skipped level is read as approved level.

| # | Level | Verification | Failure |
| --- | --- | --- | --- |
| 1 | Lint | `hadolint` via container, with the skill's `.hadolint.yaml` | to |
| 2 | Build | Build the final target — if you don’t build it, nothing else matters | to |
| 3 | Inspection | **Fail:** `USER` root or empty, secret in `docker history`, `CMD`/`ENTRYPOINT` in shell form, base `latest`. **Warning:** size, missing `HEALTHCHECK` | to / notify |
| 4 | Climb | `up -d --wait` — services reach healthy in timeout | to |
| 5 | Support | `RestartCount == 0` and `status == running` after ~30s | to |
| 6 | Answer | `curl` **from host** on published port → 2xx | conditional |
| — | Teardown | `down -v` in isolated project, in `trap`, including in failure | always |

Fail-fast between levels.

**Level 5 is not optional.** `up -d --wait` returns exit 0 and prints `Healthy` to container in restart loop when the service does not declare `HEALTHCHECK` — behavior verified. Without checking `RestartCount`, the gate approves an image that does not run.

**Applicability by project:**

| Nature | Levels |
| --- | --- |
| HTTP Service | 1–6 |
| Worker/consumer/cron | 1–5 (does not expose port) |
| CLI / job batch | 1–3 + exit code 0 — inverted criteria: container that ends is **success** |
| Sem `compose.yaml` | 1–3 |

Exact commands, `.hadolint.yaml` and traps for each level are in `references/quality-validation.md`.

### Creation and validation report

Delivery to the user **always** ends with a two-part report. It is what transforms "I created the files" into "I created them and proved that they work".

**Part A — what was created or changed.** One item per file, each carrying the built-in design decision: how many stages and why, chosen base, runtime user, healthcheck mechanism, compose services and how they are ordered. I never just "created the Dockerfile".

**Part B — the gate**, one line per level:

| # | Level | Result | Evidence |
| --- | --- | --- | --- |
| 1 | Lint | ✅ | hadolint exit 0, 0 findings |
| 2 | Build | ✅ | `--target runtime` ok, image 66 MB |
| 3 | Inspection | ✅ | `USER=app`, exec form, without secret in `history`, pinned base |
| 4 | Subida | ✅ | app e db `healthy` |
| 5 | Support | ✅ | `RestartCount=0`, `running` after 30s |
| 6 | Resposta | ✅ | `GET /` → 200 |
| — | Teardown | ✅ | `down -v`, `docker volume ls` identical before/after |

Report rules:

- **Evidence, not adjective** — `RestartCount=0 after 30s`, not "stable container". The number is the proof; the adjective is opinion
- Level **not applicable** enters as `n/a` with the reason (`worker does not expose a port`) — does not disappear from the table
- Level **not executed** enters as `⚠️ not run` with the reason
- Failure comes with the probable cause and the log or command excerpt that highlights it, never alone ❌
- Findings **outside the Docker scope** found along the way (secret hardcoded in code, test dependency in production requirements) go in a short section at the end, explicitly marked as **not fixed**
- Don't announce approval without the table — the report is the proof, not the summary of it

---

## Anti-patterns

- `FROM <image>:latest` — unpredictability, non-reproducible builds
- `COPY . .` before dependency manifests — invalidate cache on every commit
- `COPY --from=builder /app /app` — copying the entire build directory undoes multi-stage
- Final stage with compiler, package manager, or compiled language source code
- Extra stage (`lint`, `test`) that no one consumes via `--target` — dead weight
- `RUN apt-get install` without `rm -rf /var/lib/apt/lists/*` — bloats the layer
- Secrets in `ARG` or `ENV` — written to image history
- Run as root at runtime
- External Healthcheck (curl to another service) — cascading failure during incidents
- `depends_on` without `condition: service_healthy` when there is real boot order
- `compose.yaml` with `version:` — obsolete, generates warning
- Bind mount of `node_modules`/`.venv` from host into container — host architecture may differ
- Adding test service to the project's `compose.yaml` just to validate — pollutes the artifact and validates a configuration that is not the real one
- Validate with `docker compose exec ... curl` — the minimum image that the skill tells you to build does not have `curl` or shell
- `docker compose down -v` without isolated project name — deletes developer data volume
- Treat successful `up -d` as running application — restart loop goes unnoticed
- Deliver Dockerfile or compose without running the gate — "it should work" is not validation
- Asking “do you want me to validate?” — the gate is isolated and non-destructive, runs by default
- Report approval without the evidence table, or omit a level that was not run from the table
