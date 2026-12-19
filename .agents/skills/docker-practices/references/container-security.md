# Container security

> **When to read:** before uploading an image to production for the first time. When reviewing someone else's Dockerfile. When someone mentions "image scan", "supply chain" or "CVE" and you don't know what is expected of you.

## Index

1. [Mental model: what can go wrong](#mental-model-what-can-go-wrong)
2. [Why `USER root` at runtime is a problem](#why-user-root-at-runtime-is-a-problem)
3. [Secrets: what not to do and what to do](#secrets-what-not-to-do-and-what-to-do)
4. [Supply chain: where does your image come from](#supply-chain-where-does-your-image-come-from)
5. [Vulnerability Scans: What to Expect](#vulnerability-scans-what-to-expect)
6. [Common beginner mistakes](#common-beginner-mistakes)

---

## Mental model: what can go wrong

Container is not a real sandbox. It is a **Linux process with isolated namespaces and cgroups**, but sharing the same host kernel. This means:

- If your app is compromised (RCE), the attacker starts **inside** the container, but has all the tools that are in the image.
- If the container runs as root, and the attacker manages a *container escape* (rare, but it exists), he becomes root on the host.
- Everything in the image (including layer history) is potentially exposed if the registry is public or widely readable.

The right question isn't "how to prevent invasion" — it's **"if they invade, what will be the impact?"**. Every security decision in the Dockerfile reduces this impact.

| Risk | Symptom | Mitigation |
| --- | --- | --- |
| Attacker uses image tools | RCE can run `nmap`, `curl`, `bash` | Minimal image (slim/distroless), no extra tools |
| Privilege escalation | Attacker becomes root on the container, then on the host | `USER` non-root, `allowPrivilegeEscalation: false` |
| Leaked Secrets | Token published in public registry, in logs, in layers | Never on `ARG`/`ENV`. Use BuildKit secrets or runtime injection |
| Malicious image | You pulled `nginx:latest` and came crypto miner | Pinning by SHA, internal registry, scan |
| Known vulnerability | CVE in base libssl | Update base regularly, automatic scan in CI |

## Why `USER root` at runtime is a problem

By default, processes inside a container run as the container's `root`. This is comfortable (without `permission denied`) but dangerous:

- `root` in the container **is the same UID 0 as the host**, separated by namespaces. If namespacing fails (kernel vulnerability, misconfiguration), root is root.
- Attacker who compromises the app can write to `/etc`, install packages, persist.
- Compliance (PCI, SOC2) costuma exigir non-root.

### How to switch to non-root

Official images usually already create a user (`node`, `nginx`, `postgres`). Use it:

```dockerfile
FROM node:20-slim
WORKDIR /app
COPY --chown=node:node . .   # adjust owner BEFORE switching to non-root
RUN npm ci
USER node                     # daqui pra frente, processos rodam como node
CMD ["node", "index.js"]
```

When the base does not have a ready user:

```dockerfile
FROM debian:12-slim
RUN groupadd --system --gid 1001 app && \
    useradd --system --uid 1001 --gid app --no-create-home app
WORKDIR /app
COPY --chown=app:app . .
USER app
CMD ["./server"]
```

### Why `--chown` Matters

If you do `COPY . .` before `USER app` without `--chown`, the files are owned by `root:root`. When the `app` process tries to write to the directory (logs, cache, uploads), it will fail with `permission denied`. You will discover this in production, at 3 am.

### When the app needs root to upload

Legitimate cases: bind to port < 1024 (ex: `:80`). Solutions:

- Use porta alta no container (`:8080`) e mapeie no orquestrador
- Use `setcap CAP_NET_BIND_SERVICE=+ep /usr/bin/myapp` in Dockerfile, then `USER app`
- On K8s, prefer to listen on high port — Service maps 80 → 8080

## Secrets: what not to do and what to do

### The deadly sin: `ARG` or `ENV` for secret in build

```dockerfile
# NEVER DO THIS
ARG NPM_TOKEN
RUN npm config set //registry.npmjs.org/:_authToken $NPM_TOKEN && npm ci
```

Why is it a problem:

- `ARG` is recorded in the image history. `docker history` shows. `docker inspect` shows.
- If the image goes to a registry and someone pulls it, they have the token.
- Even erasing subsequent layers does not remove it — layers are immutable.

This error has already leaked production tokens into public registries several times. I'm not exaggerating — it's one of the most common leaks.

### O caminho certo: BuildKit secrets

BuildKit (enabled with `# syntax=docker/dockerfile:1.x` on top) supports secret mounts in build, which **do not persist across any layer**:

```dockerfile
# syntax=docker/dockerfile:1.7
FROM node:20-slim
WORKDIR /app
COPY package*.json ./
RUN --mount=type=secret,id=npm_token \
    npm config set //registry.npmjs.org/:_authToken $(cat /run/secrets/npm_token) && \
    npm ci && \
    npm config delete //registry.npmjs.org/:_authToken
```

Build:

```bash
docker build --secret id=npm_token,env=NPM_TOKEN -t myapp .
```

The secret is available during `RUN` in `/run/secrets/npm_token`, but leaves the layer when `RUN` ends.

### Secrets at runtime: never in the Dockerfile

Bank password, API token, private key — these should **not appear anywhere** in the Dockerfile. They enter when the container runs:

| Origin | How to pass | Use when |
| --- | --- | --- |
| Environment variable | `docker run -e DATABASE_URL=...` | Local Dev, Prototyping |
| `env_file:` in Compose | Uncommitted `.env` file | Local Dev |
| Orchestrator secret manager | Assembled K8s `Secret`, AWS Secrets Manager, Vault | Production |
| Sidecar or init container | Vault Agent, AWS Parameter Store agent | When auto-rotate matters |

### How to know if a secret was leaked in the image

```bash
docker history myapp:latest --no-trunc
docker inspect myapp:latest | grep -A 50 "Env\|Cmd"
```

Look for token-looking strings (`ghp_`, `sk-`, long Base64 values, JWTs).

To actually audit, use `dive` (`brew install dive`) — it opens each layer and shows what went in/out.

## Supply chain: where does your image come from

When you do `FROM node:20`, you are relying on:

1. **Docker Hub** (or registry whichever you use) — has not been hijacked
2. **Image maintainer `node`** (Node.js Foundation) — did not publish malicious image
3. **Package chain in image** — Debian/Alpine was not committed at source
4. **Tag has not been moved** since you tested - without SHA pinning, this can happen

Each of these ends has already been attacked in real life (2022-2024 had public cases in all of them).

### Practical defenses for beginners

| Practice | Why | Cost |
| --- | --- | --- |
| Use **official images** or from recognized suppliers (Microsoft, Bitnami, Chainguard, Google) | Reduces risk of malicious image | Zero |
| **Pin by SHA** in sensitive workloads (`FROM node@sha256:abc...`) | Tag cannot be moved without you knowing | Small — Renovate/Dependabot keeps updated |
| **Internal registry as mirror** | Controlled pull grip, automatic scan | Medium — requires infra |
| **Renovate/Dependabot** to update base regularly | New CVEs are discovered every week | Small — initial config |
| **Cosign / sigstore** to verify signature | Cryptographic guarantee of origin | Medium — requires team adoption |

### What a beginner should do at a minimum

1. Always pinned tag (`node:20.11.1-slim`, not `node:20` nor `node:latest`).
2. Images only from recognized suppliers.
3. In CI, run a scan (next section) and block if critical/high CVE appears.

This already covers 90% of practical risks.

## Vulnerability Scans: What to Expect

Tools like **Trivy**, **Grype**, **Snyk**, **Docker Scout** open your image, extract the package list (Debian/Alpine/wheels Python/npm dependencies) and cross-reference it with public CVE banks.

Typical output:

```
nginx:1.23.4-alpine (alpine 3.17.0)
═══════════════════════════════════
Total: 12 (UNKNOWN: 0, LOW: 5, MEDIUM: 4, HIGH: 2, CRITICAL: 1)

CRITICAL  CVE-2023-12345  openssl  3.0.7-r0  →  3.0.8-r0
HIGH      CVE-2023-67890  zlib     1.2.13-r0 →  1.2.13-r1
...
```

### Como reagir

| Severity | Typical reaction |
| --- | --- |
| **CRITICAL** | Bloquear deploy. Atualizar base ou patchar |
| **HIGH** | Block production deployment. Sprint to resolve |
| **MEDIUM** | Monitor, resolve in the next cycle |
| **LOW / UNKNOWN** | Document, ignore with deadline |

### What beginners need to know

- Every image **will have** some CVEs. Zero CVEs in a complex image is almost impossible. Focus is on CRITICAL and HIGH.
- Updating the base (`node:20.11.1` → `node:20.11.2`) usually resolves several of them at once.
- Some CVEs **don't affect you** (e.g. vulnerability in command util that your app doesn't use). But arguing on a case-by-case basis is difficult. Cheaper to upgrade.
- Distroless and alpine generally have a lot less CVEs because they have a lot less software.

### Onde rodar o scan

- **Locally** during new image development
- **In CI** before publishing — blocking if high severity appears
- **Periodically in registry** (Trivy server, Harbor scan) — new CVEs appear for images already published

Simple example in CI (GitHub Actions):

```yaml
- uses: aquasecurity/trivy-action@master
  with:
    image-ref: 'myapp:${{ github.sha }}'
    severity: 'CRITICAL,HIGH'
    exit-code: '1'
```

## Common beginner mistakes

### "Works in dev but fails in production with `permission denied`"

You switched to non-root, but the app tries to write to `/var/log` or `/app/cache`. Solutions:

- Make the app write to `/tmp` or to a volume mounted with the correct chown
- In the Dockerfile, `RUN mkdir -p /app/cache && chown -R app:app /app/cache` BEFORE `USER app`

### "Coloquei .env no .dockerignore mas o secret vazou"

`.dockerignore` prevents copying by `COPY . .`, but does **not** invalidate previous layers. If you did `COPY .env ./` in an old build, the layer with `.env` may be cached locally or in the registry.

Solution: regenerate the image from scratch, and regenerate the secret too (assume it was leaked).

### "My container needs elevated privileges to run"

It is almost always a lack of more surgical configuration:

- Access specific `/dev/...` → `--device` instead of `--privileged`
- Specific capabilities → `--cap-add NET_ADMIN` instead of `--privileged`
- Host mount → specific bind mount, not `--privileged`

`--privileged` is pretty much "turn off all protections". Reserved for very rare cases (running Docker inside Docker in CI, some drivers).

### "I use `latest` because I always want the newest version"

`latest` is a mutable tag. You're not getting "the newest" — you're getting "whatever's behind that tag now." It could be an old version that no one has updated. It could be a new version that broke compatibility. Use Renovate/Dependabot to deliberately update.

### "I trust any image that has a lot of pulls"

Pulls do not validate trust. `someuser/nginx-with-modules` can have 100k pulls and be maintained by one person, without auditing. Official images (Docker Official Images) and "Verified Publishers" have minimum validation from Docker Hub. For the rest, read the Dockerfile (must be public) or prefer to mirror internally.

---

**Principle that sums it all up:** container security is layered. Each alone will not resolve the issue, but together they reduce the impact of each bad scenario. For a beginner, the essential minimum is: **non-root + secrets outside the image + pinned tag + CI scan**. This already puts you ahead of the majority.
