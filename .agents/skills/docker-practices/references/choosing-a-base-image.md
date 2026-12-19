# Escolhendo a base image

> **When to read:** when starting a new Dockerfile and unsure between `python:3.12`, `python:3.12-slim`, `python:3.12-alpine` or `gcr.io/distroless/python3`. When trying to understand why your Python app installed on alpine but broke at runtime. When reducing the size of an image that is huge.

## Index

1. [What is a "base image" in fact?](#what-is-a-base-image-in-fact)
2. [The four main families](#the-four-main-families)
3. [Comparison table](#comparison-table)
4. [The alpine drama: glibc vs musl](#the-alpine-drama-glibc-vs-musl)
5. [When to use distroless](#when-to-use-distroless)
6. [Tags: latest, semver, SHA — what each one means](#tags-latest-semver-sha--what-each-one-means)
7. [Common beginner mistakes](#common-beginner-mistakes)

---

## What is a "base image" in fact?

When you write `FROM node:20-slim`, you are saying "start with this operating system already configured, with Node 20 installed". The base image includes:

- **Minimum Linux distribution** (Debian, Ubuntu, Alpine, or none in the case of distroless)
- **Language runtime** (Node, Python, Java, Go) already installed
- **Basic C libraries** (glibc or musl) — the "skeleton" that most binaries rely on
- **Default users and directories** (usually already has a non-root user like `node`, `app`, etc.)

The choice of base is not aesthetic. Affects:

| Dimension           | Why                                                                          |
| ------------------- | ---------------------------------------------------------------------------- |
| **Final size**      | Can vary 10× between alpine and default                                      |
| **Attack surface**  | Default image has `bash`, `apt`, `curl`, `wget` — attacker loves it          |
| **Compatibilidade** | Algumas libs Python/Node esperam glibc; alpine usa musl                      |
| **Build speed**     | Default image already has tools; alpine forces you to install                |
| **CVEs**            | Mais software = mais CVEs no scan. Alpine e distroless reduzem drasticamente |

## The four main families

### 1. Default (Debian/Ubuntu cheia)

Example: `node:20`, `python:3.12`, `golang:1.22`.

Comes with:

- Full distribution (Debian bookworm/Ubuntu jammy)
- Compiladores, headers, ferramentas (`gcc`, `make`, `curl`, `git`)
- Pacotes auxiliares
- Tipicamente 700 MB – 1 GB

**Use when:**

- You are learning and want to focus on the app, not the image
- Build needs to compile C extensions (`pip install` which uses `gcc`)
- In-stage multi-stage `builder` (disposable)

**Don't use it in production as a runtime** — you're paying for gigabytes that you don't use.

### 2. Slim

Example: `node:20-slim`, `python:3.12-slim`.

It's the same Debian base, but **stripped down**: no build tools, no doc, no locales. Maintains glibc compatibility.

- Tipicamente 150 – 300 MB
- 90% of production cases must use slim

**Use when:**

- Multi-stage production runtime
- Do you need `pip install` to work with precompiled wheels (usually yes)
- Want glibc stability without the weight of the full image

### 3. Alpine

Example: `node:20-alpine`, `python:3.12-alpine`.

**Very** minimal Linux distribution, based on **musl** (not glibc) and **busybox**.

- Tipicamente 50 – 100 MB
- Imagem extremamente enxuta
- Uses `apk` instead of `apt` (different package manager)

**Use when:**

- Size matters a lot (edge, IoT, function cold-start)
- Your app is Go, Rust or any static binary
- You know what you're doing with musl (see drama section)

**Don't use blindly for Python/Node without testing** — read the alpine drama section.

### 4. Distroless

Example: `gcr.io/distroless/static`, `gcr.io/distroless/nodejs20`, `gcr.io/distroless/python3`.

Maintained by Google. **No Linux distribution**: no shell, no package manager, no debug tools.

- Tipicamente 20 – 70 MB
- You can't give `docker exec` with `bash` — there is no bash
- Just the minimum runtime + its dependencies

**Use when:**

- Static binaries (Go, Rust, Java jlink) — `gcr.io/distroless/static`
- Critical production where minimal attack surface is a priority
- You have confidence in the app — remote debugging becomes more difficult

## Comparison table

Simple Node.js app (`hello world` with Express):

| Base                         | Final size | Do you have `bash`? | Do you have `apt`/`apk`? | Do you have `curl`? | Typical CVEs | Compatibility  |
| ---------------------------- | ---------- | ------------------- | ------------------------ | ------------------- | ------------ | -------------- |
| `node:20`                    | ~1 GB      | ✅                   | apt                      | ✅                   | Dezenas      | Total          |
| `node:20-slim`               | ~200 MB    | ✅                   | apt (limitado)           | ❌                   | Poucos       | Total          |
| `node:20-alpine`             | ~120 MB    | ❌ (sh)              | apk                      | ❌                   | Very few     | musl (careful) |
| `gcr.io/distroless/nodejs20` | ~150 MB    | ❌                   | ❌                        | ❌                   | Minimum      | glibc          |

(Approximate sizes — vary by version and what your app installs.)

## The alpine drama: glibc vs musl

Every Linux distribution needs a **standard C library** (libc) to make system calls. Almost everyone uses **glibc**. Alpine uses **musl** — an alternative, lighter, stricter implementation.

For many languages ​​this is transparent. For Python and Node, **sometimes it isn't**.

### The classic case: Python packages with C extensions

Packages like `numpy`, `pandas`, `psycopg2`, `cryptography`, `Pillow` have C extensions. When you do `pip install`, on distributions with glibc:

1. `pip` downloads a **pre-compiled wheel** (`*.whl`) with the extension already built
2. Installation is instantaneous

In alpine (musl):

1. `pip` doesn't find wheel compatible with musl (most published wheels are for glibc — tag `manylinux`)
2. `pip` baixa o **source** e tenta compilar
3. You need to have `gcc`, `musl-dev`, `python3-dev`, `libffi-dev`, headers from the C lib that the package uses…
4. Compilation takes 5+ minutes
5. Talvez nem funcione

Result: the "alpine that was supposed to be lightweight" became a 30-line Dockerfile installing build dependencies, and its CI became 10× slower.

### When alpine is worth it

| Linguagem  | Alpine vale?                                                             |
| ---------- | ------------------------------------------------------------------------ |
| **Go**     | Yes, always. Static binary, does not depend on libc                      |
| **Rust**   | Yes, with `--target x86_64-unknown-linux-musl`                           |
| **Java**   | Yes with Eclipse Temurin alpine, or jlink + distroless                   |
| **Node**   | Generally yes. Beware of native packages (`bcrypt`, `sharp`, `node-gyp`) |
| **Python** | Careful. Slim is usually a better option                                 |
| **.NET**   | .NET 8+ has builds for alpine, but slim works better                     |

### Practical heuristics

> If your app doesn't have native dependencies (C extensions), alpine is great. If so, **slim** is the safe choice. Distroless is the next step when you've mastered multi-stage.

## When to use distroless

Distroless shines when:

1. **Your app is a static binary.** Go compiled with `CGO_ENABLED=0` is a single binary that runs on `gcr.io/distroless/static` (~2 MB base!).
2. **You want minimal attack surface in production.** Without shell, attacker who achieves RCE does not have `/bin/bash` to initiate reverse shell. Without `wget`/`curl`, exfiltration downloads become more difficult.
3. **Compliance requires.** Frameworks like CIS Docker Benchmark view distroless favorably.

Mas:

- **Debug becomes more difficult.** Without `kubectl exec -it pod -- bash`. You use `kubectl debug` with ephemeral imaging.
- **Learning curve.** Not the place to start.

Typical pattern for Go:

```dockerfile
FROM golang:1.22 AS builder
WORKDIR /app
COPY . .
RUN CGO_ENABLED=0 go build -o /server ./cmd/server

FROM gcr.io/distroless/static:nonroot
COPY --from=builder /server /server
USER nonroot
ENTRYPOINT ["/server"]
```

Final image: ~10 MB. No shell, no package manager, just the binary.

## Tags: latest, semver, SHA — what each one means

Tags in registries are **mutable pointers** to a digest (immutable SHA). When you use `node:20`, you are getting "whatever is behind that tag now".

| Tag                     | Stability              | When it makes sense                                                 |
| ----------------------- | ---------------------- | ------------------------------------------------------------------- |
| `latest`                | None                   | Never in production. In ad-hoc scripts, perhaps.                    |
| `20`                    | Comes with minor/patch | Acceptable in dev. Fragile in production.                           |
| `20.11`                 | Automatic patches      | OK for many projects.                                               |
| `20.11.1`               | Pinned by version      | Recommended in production.                                          |
| `20.11.1-slim`          | Version + variant      | Idem.                                                               |
| `node@sha256:abc123...` | Truly immutable        | Maximum reproducibility. Can use with Renovate/Dependabot updating. |

### Why avoid `latest`

Real scenario, common in poorly configured pipelines:

1. Friday 6pm, deploy "everything goes well". `FROM node:latest` resolved to `node:20.11.1`.
2. Sunday morning, maintainer publishes `node:20.12.0` with subtle change in DNS resolution.
3. Monday, first new pod is created, pulls `latest`, now resolves to `20.12.0`.
4. App starts crashing intermittently. You spend 4 hours debugging.
5. Code diff: zero lines. Image diff: new version of the base.

Pin version avoids this scenario. Updates are **deliberate**, not accidental.

## Common beginner mistakes

### "Everything runs on my machine but explodes on the CI"

You used `node:20` locally, and the CI pulled another version of the same tag after an update. Pinde patch.

### "I migrated to Alpine and the build was 10× slower"

Your app has dependencies on C extensions. Alpine caused `pip`/`npm` to fall into the build path. Go back to slim.

### "The image is tiny but the app crashes"

You may be using alpine with lib that needs glibc. Typical errors: `Error loading shared library ld-linux-x86-64.so.2: No such file or directory`. Switch to slim or distroless.

### "Distroless broke my healthcheck that used curl"

Distroless does not have `curl`. Healthcheck on distroless has to use native HTTP — usually an endpoint that your app exposes and the orchestrator calls externally, or a small Go binary that you copy into the image.

### "I placed `:latest` in an educational environment, students saw different results"

Pinning version is important even in demos. Anyone who reproduces your tutorial 3 months later wants to see the same behavior.

---

**Heuristic that sums it all up:**

| Situation                                | Start with                                              |
| ---------------------------------------- | ------------------------------------------------------- |
| I'm learning, I want to focus on the app | `<lang>:<version>-slim`                                 |
| Typical Node/Python production           | `<lang>:<version>-slim` in multi-stage                  |
| Go/Rust app in production                | `gcr.io/distroless/static` in multi-stage               |
| Cold start critical (Lambda, edge)       | Alpine if compatible, distroless if static binary       |
| Build needs gcc                          | Full image in builder stage, slim/distroless in runtime |

Pin version. Always.
