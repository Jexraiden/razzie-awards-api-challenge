# Docker Compose practices

> **When to read:** when setting up the local environment of an app that depends on database/Redis/queue. When `docker compose up` "goes up" but the app does not respond. By separating dev and production scenarios in the same project. To understand why `depends_on` simple is not enough.

## Index

1. [What Compose solves (and what it doesn't)](#what-compose-solves-and-what-it-doesnt)
2. [Anatomy of a commented compose.yaml](#anatomy-of-a-commented-composeyaml)
3. [Simple `depends_on` vs `condition: service_healthy`](#simple-depends_on-vs-condition-service_healthy)
4. [Healthcheck: what it does and how to design a good one](#healthcheck-what-it-does-and-how-to-design-a-good-one)
5. [Override pattern: dev vs production in the same project](#override-pattern-dev-vs-production-in-the-same-project)
6. [Volumes: bind mount vs named volume](#volumes-bind-mount-vs-named-volume)
7. [Profiles: optional services](#profiles-optional-services)
8. [Common beginner mistakes](#common-beginner-mistakes)

---

## What Compose solves (and what it doesn't)

Docker Compose is a tool for **orchestrating multiple containers on a single host** — typically your development machine. Solve:

- Upload multiple containers with one command (`docker compose up`)
- Make them see each other through internal DNS (`api` can connect to `db` by name)
- Manage consistent volumes and networks
- Reproduce the same environment between team machines (everyone on the same `compose.yaml`)

**Does not resolve:**

- Orchestration in production (use Kubernetes, Nomad, ECS, Swarm)
- Auto-scaling, rolling updates, advanced self-healing
- Multi-host (Compose runs everything on one host)

For beginners, the correct usage is: **Compose = local development environment**. In production it is another tool.

## Anatomy of a commented compose.yaml

```yaml
services:
```

The central unit of Compose. Each service corresponds to a container (or group, with `replicas`).

```yaml
  api:
    build: .
```

`build: .` instructs Compose to build an image from `Dockerfile` in the current directory before moving up. Alternative: `image: meuapp:dev` to use a ready-made image.

```yaml
    ports:
      - "3000:3000"
```

Maps host port to container port. Format: `"host:container"`. In dev, exposing ports is ok. In production, generally only the reverse proxy exposes.

```yaml
    environment:
      DATABASE_URL: postgres://postgres:postgres@db:5432/app
      NODE_ENV: development
```

Variables injected into the container. Note that the database host is `db` — the name of the service — not `localhost`. Compose's internal DNS resolves this.

```yaml
    depends_on:
      db:
        condition: service_healthy
```

Makes the `api` service wait for the `db` service to be **healthy** before rising. See dedicated section — this is one of the most misunderstood parts of Compose.

```yaml
    volumes:
      - ./src:/app/src
      - /app/node_modules
```

- `./src:/app/src` — bind mount: local code goes into the container. Hot reload works.
- `/app/node_modules` — anonymous volume: protects the container's `node_modules` from being overwritten by the code's bind mount.

```yaml
  db:
    image: postgres:16.2-alpine
    environment:
      POSTGRES_USER: postgres
      POSTGRES_PASSWORD: postgres
      POSTGRES_DB: app
    volumes:
      - db-data:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U postgres"]
      interval: 5s
      timeout: 3s
      retries: 10
      start_period: 10s
```

- `image:` instead of `build:` — direct official image.
- `db-data:/var/lib/postgresql/data` — named volume. Persists between `docker compose down`/`up`. **Valid up to Postgres 17.** From 18 onwards, the image stores data in `/var/lib/postgresql/<major>/docker` and refuses volume in `.../data` (`in 18+ ... /var/lib/postgresql/data (unused mount/volume)`, restart loop): mount in `/var/lib/postgresql`.
- `healthcheck:` — Defines what "healthy" means for this service. See dedicated section.

```yaml
volumes:
  db-data:
```

Declaration of named volumes in the root. If you don't declare it here, the service fails to start.

## Simple `depends_on` vs `condition: service_healthy`

Most common beginner mistake in Compose:

```yaml
services:
  api:
    build: .
    depends_on:
      - db   # ← this only waits for the CONTAINER to start, not for the service to be ready
  db:
    image: postgres:16
```

What happens:

1. Compose sobe o container `db`.
2. Postgres starts initializing (creates directory, starts process, opens socket — takes 3-5 seconds).
3. Compose sees the **container** running and uploads `api`.
4. App tries `psql -h db` on first statement: **connection refused** — Postgres has not finished uploading yet.
5. App crashes with connection error.

Simple `depends_on:` (list) only guarantees **container creation order** — it does not guarantee that the service inside it is ready.

### The correct version

```yaml
services:
  api:
    build: .
    depends_on:
      db:
        condition: service_healthy

  db:
    image: postgres:16
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U postgres"]
      interval: 5s
      timeout: 3s
      retries: 10
      start_period: 10s
```

Agora:

1. Compose sobe `db` e roda `pg_isready` a cada 5s.
2. Postgres inicializa.
3. `pg_isready` retorna sucesso.
4. Container fica `healthy`.
5. **Just now** Compose uploads `api`.

The golden rule: **every service that has dependents must have `healthcheck`**. Without healthcheck, `condition: service_healthy` does not work (status becomes `none`).

### Other conditions

| Condition | When to use |
| --- | --- |
| `service_started` | Equivalent to depends_on list (default) — order only |
| `service_healthy` | Wait for healthcheck to pass — what you want 99% of the time |
| `service_completed_successfully` | For one-shot services (migrations) — wait exit 0 |

Migration pattern:

```yaml
services:
  migrate:
    build: .
    command: ["npm", "run", "migrate"]
    depends_on:
      db:
        condition: service_healthy

  api:
    build: .
    depends_on:
      migrate:
        condition: service_completed_successfully
```

## Healthcheck: what it does and how to design a good one

Healthcheck is a command that Docker runs periodically within the container. If it passes (exit 0), container is `healthy`. If it fails (exit ≠ 0) more than `retries` times, it becomes `unhealthy`.

### Anatomia

```yaml
healthcheck:
  test: ["CMD-SHELL", "pg_isready -U postgres"]
  interval: 5s         # de quanto em quanto tempo testar
  timeout: 3s          # maximum command time before considering failure
  retries: 10          # consecutive failures before becoming unhealthy
  start_period: 10s    # initial time where failures DO NOT count
```

`start_period` is the part that beginners forget. Without it, during the first 5s the service fails the healthcheck (because it hasn't even gone up yet) and the `retries` counter starts to overflow before the service has a chance.

### Good practice: local healthcheck

Healthcheck should check **the local service**, not external dependencies:

| Bom | Ruim |
| --- | --- |
| `pg_isready` no Postgres | `pg_isready -h outraDB` no Postgres |
| `curl localhost:3000/health` na sua API | `curl outraAPI/health` na sua API |
| `redis-cli ping` no Redis | `redis-cli -h outroRedis ping` |

Why? If your API depends on another API in healthcheck, and the other API becomes unstable, **yours also becomes `unhealthy`** — in cascade. In production, this becomes multiple service disruption.

### Healthcheck in apps you are developing

Create a `/health` (or `/livez`) endpoint that:

1. Answer 200 if the process is alive
2. **No** checks bank/cache/external services (leave that to `/readyz` to separate)
3. It's lightweight — doesn't log in, doesn't make queries, returns in <100ms

```yaml
api:
  build: .
  healthcheck:
    test: ["CMD", "curl", "-fsS", "http://localhost:3000/health"]
    interval: 10s
    timeout: 3s
    retries: 3
    start_period: 30s
```

If your image does not have `curl` (e.g. distroless), use the language runtime:

```yaml
test: ["CMD", "node", "-e", "require('http').get('http://localhost:3000/health', r => process.exit(r.statusCode === 200 ? 0 : 1))"]
```

## Override pattern: dev vs production in the same project

You have a `compose.yaml` that describes the base scenario. For environment-specific adjustments, use **override files**.

### Compose Convention

| Arquivo | Lido automaticamente? |
| --- | --- |
| `compose.yaml` | Yes, always |
| `compose.override.yaml` | Yes, automatically, on top of the base |
| `compose.prod.yaml` (or other name) | No — needs explicit `-f` |

### Useful pattern

`compose.yaml` (base — no environment decisions):

```yaml
services:
  api:
    image: myapp:${TAG:-dev}
    environment:
      NODE_ENV: ${NODE_ENV:-development}
  db:
    image: postgres:16-alpine
    volumes:
      - db-data:/var/lib/postgresql/data

volumes:
  db-data:
```

`compose.override.yaml` (read auto in dev — adds what dev needs):

```yaml
services:
  api:
    build: .                       # dev builda local
    volumes:
      - ./src:/app/src             # hot reload
      - /app/node_modules
    ports:
      - "3000:3000"
      - "9229:9229"                # debug port
    environment:
      DEBUG: "*"
  db:
    ports:
      - "5432:5432"                # expor pra IDE conectar
```

`compose.prod.yaml` (unread auto — used with `-f`):

```yaml
services:
  api:
    image: myregistry.io/myapp:${TAG}
    restart: unless-stopped
    deploy:
      replicas: 3
```

Production use:

```bash
docker compose -f compose.yaml -f compose.prod.yaml up -d
```

### Why this structure is elegant

- The base `compose.yaml` is minimal and environmentally friendly.
- Devs on the team don't need to do anything — `docker compose up` reads the override automatically.
- Production is explicit — whoever runs it needs to pass `-f compose.prod.yaml` deliberately.
- There is no `if env == "dev"` spread in compose.

## Volumes: bind mount vs named volume

| Type | Syntax | Persistence | Typical usage |
| --- | --- | --- | --- |
| **Bind mount** | `./src:/app/src` | Maps host directory | Code in dev (hot reload) |
| **Named volume** | `db-data:/var/lib/...` | Gerenciado pelo Docker | Dados persistentes (banco, fila) |
| **Anonymous volume** | `/app/node_modules` | Managed by Docker, Unnamed | Protect folder inside container |
| **`tmpfs`** | `tmpfs: /tmp` | RAM (does not persist) | Sensitive Temporary Cache |

### Why `node_modules` needs special treatment

Common scenario: you bind mount the code and the container's `node_modules` disappears.

```yaml
volumes:
  - ./:/app           # ← bind mount monta tudo
```

What happens:

1. Image was built with `node_modules` on `/app/node_modules` (full, with binaries compiled for Linux).
2. Bind mount mounts the host's `./` on top of `/app`. Your host **doesn't have** `node_modules` (you're on Mac/Windows).
3. Container sees `/app/node_modules` empty. App crashes.

Solution: more specific anonymous volume **after** bind mount:

```yaml
volumes:
  - ./:/app
  - /app/node_modules    # ← preserves what came from the image
```

The order matters: the anonymous volume takes precedence over the bind mount in the more specific path.

### `:ro` for read-only

Volumes podem ser montados read-only:

```yaml
volumes:
  - ./configs:/app/configs:ro
```

Useful when the container should not modify — configs, sources, certificates.

### Bind mount in production: avoid

In production, bind mount ties you to the host's filesystem. You cannot move the container to another node without replicating the filesystem. Use named volumes (with a network-persistent storage driver) or external orchestrator volumes.

## Profiles: optional services

Scenario: `compose.yaml` has the app + bank. But you also have Grafana, Jaeger, MailHog that only come up when you are debugging observability or email. You don't want them going up all the time.

```yaml
services:
  api:
    build: .

  db:
    image: postgres:16

  grafana:
    image: grafana/grafana
    profiles: ["observability"]

  mailhog:
    image: mailhog/mailhog
    profiles: ["email-dev"]
```

By default, `docker compose up` only goes up to `api` and `db`.

To activate profile:

```bash
docker compose --profile observability up
```

For multiples:

```bash
docker compose --profile observability --profile email-dev up
```

Advantage over comments: everything is in the same file, discovery is easy, new devs see that they exist but only upload them when they need to.

## Common beginner mistakes

### "Everything works, but the API connects before the bank is ready"

Use `condition: service_healthy` and healthcheck on the bench. `depends_on` simple is not enough.

### "I changed the code but the container didn't update"

- Bind mount missing from code in dev (`./src:/app/src`)
- You are using `image:` instead of `build:` — old image is cached
- The process inside the container does not have hot reload (run `npm run dev` instead of `node dist`)

### "Runs on Linux, does not run on Mac/Windows"

- Bind mount on Mac/Windows has worse performance (filesystem overlay). Use named volumes when possible for hot paths.
- Absolute host paths break between OSes. Use relative paths in `compose.yaml`.

### "I restarted and the bank lost the data"

- You either didn't declare a named volume, or you declared bind mount to a directory that doesn't exist between runs.
- Check: `docker compose down` (without `-v`) preserves named volumes. `docker compose down -v` deletes them.

### "I put `version: '3.8'` at the top but it gives a warning"

`version:` is deprecated in Compose V2 (2022+). Erase the line.

### "project's .env leaks credentials"

`.env` is automatically read by Compose for interpolation. Add `.env` to `.gitignore`. Committee `.env.example` with placeholders.

### "Container runs but cannot connect to the host"

From inside the container, `localhost` is the **container itself**, not your machine. To access the host:

- Linux: `host.docker.internal` (needs configuration) or bridge IP
- Mac/Windows: `host.docker.internal` funciona out of the box

---

**Principle that sums it all up:** Compose is a small-scale production simulator. The more you use healthchecks, depends_on with condition, named volumes and well-designed profiles, the more your dev imitates production and the fewer surprises you have when deploying.
