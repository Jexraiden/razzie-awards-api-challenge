# Quality validation

> **When to read:** before considering a "done" Dockerfile. When `docker compose up` goes up without error but you don't trust that everything is ok. When assembling a quality Docker gate on CI. When you need to prove that the image is healthy, and not just that it exists.

## Index

- [Quality validation](#quality-validation)
  - [Index](#index)
  - [What this validation checks (and what it doesn't check)](#what-this-validation-checks-and-what-it-doesnt-check)
  - [The non-invasive principle](#the-non-invasive-principle)
  - [Isolation and teardown](#isolation-and-teardown)
  - [Level 1 — Dockerfile Lint](#level-1--dockerfile-lint)
    - [O `.hadolint.yaml` desta skill](#o-hadolintyaml-desta-skill)
  - [Level 2 — Build](#level-2--build)
  - [Level 3 — Image inspection](#level-3--image-inspection)
  - [Level 4 — Startup](#level-4--startup)
  - [Level 5 — Stability](#level-5--stability)
    - [Logs are auxiliary signal, not criterion](#logs-are-auxiliary-signal-not-criterion)
  - [Level 6 — Response](#level-6--response)
  - [Adapting to the project](#adapting-to-the-project)
  - [Common beginner mistakes](#common-beginner-mistakes)
    - ["`down -v` has deleted the development bank"](#down--v-has-deleted-the-development-bank)
    - ["The gate failed but the Dockerfile is OK"](#the-gate-failed-but-the-dockerfile-is-ok)
    - ["`up -d` passed but the application does not work"](#up--d-passed-but-the-application-does-not-work)
    - ["O healthcheck nunca fica healthy"](#o-healthcheck-nunca-fica-healthy)
    - ["Hadolint complains about everything"](#hadolint-complains-about-everything)
    - ["Funciona no meu gate, falha no CI"](#funciona-no-meu-gate-falha-no-ci)

---

## What this validation checks (and what it doesn't check)

The question this gate answers is **"is the Docker artifact correct?"** — not "is the code correct?".

Concretamente, ele verifica quatro coisas:

1. Dockerfile follows conventions (level 1)
2. The build reproduces (level 2)
3. The resulting image is sane — non-root, no secret, form exec (level 3)
4. Application rises and **sustains** (levels 4–6)

What it **doesn't** do: run the project's test suite. This is a previous step, of another responsibility — unit testing a function is not the subject of a Docker skill, and an impeccable Dockerfile does not fix a wrong business rule.

This border is not arbitrary, it is technical. The best practices of this skill require building a minimal final image: without devDependencies, without a compiler, sometimes without a shell (distroless). An image like this **has no way to run the test suite** — there is no runner installed. Trying to validate code within it is fighting the very artifact you just built well.

> If your validation requires the runtime image to have the test runner, the validation is wrong — or the image is.

## The non-invasive principle

**Validation does not modify the project.** Does not add service to `compose.yaml`, does not write override file, does not change the Dockerfile.

This is not precious. A gate that needs to mutate the project to work:

- leaves garbage when it fails in the middle (the `tests:` service stays there, and someone commits it)
- validates a configuration that is **not** the one going to production — you tested the modified compose, not the real one
- You can't run on top of someone else's code without messing up their diff

Every choice of mechanism in the sections below follows from this principle: the gate observes the container **from the outside**, with the commands that Docker already offers.

## Isolation and teardown

Todo o gate roda sob um **project name dedicado**:

```bash
PROJ="$(basename "$PWD")-qa"
```

This is what makes `down -v` safe. Without `-p`, Compose uses the name of the directory — the same project that the developer uses every day — and `-v` would erase the development bank volume, with its data inside.

With the dedicated project name, `-v` only destroys the volumes that the validation itself created.

Teardown runs **always**, including when the gate fails in the middle:

```bash
trap 'docker compose -p "$PROJ" down -v --remove-orphans >/dev/null 2>&1' EXIT
```

Without `trap`, a `set -e` that aborts at level 5 leaves containers standing holding doors — and the next run fails due to collision, in an error that has nothing to do with the Dockerfile.

## Level 1 — Dockerfile Lint

Hadolint runs via container: zero installation, same version on any machine, consistent with a Docker skill.

```bash
docker run --rm -i \
  -v "$PWD/.hadolint.yaml:/cfg.yaml:ro" \
  hadolint/hadolint:v2.14.0 \
  hadolint --config /cfg.yaml - < Dockerfile
```

Two details that cost time if discovered by force:

- **Pass the config with explicit `--config`.** The image does not read `~/.config/hadolint.yaml` — mounting there has no effect and the lint runs with the default rules without warning. Mounting on `/.hadolint.yaml` works (the `WORKDIR` in the image is `/`), but it depends on this internal detail; `--config` is explicit and does not break when the image changes.
- **Pin the hadolint tag.** Using `hadolint/hadolint:latest` in a gate that deprecates `FROM ...:latest` is incoherent — and worse, it causes the lint result to change on its own when the image is updated.

### O `.hadolint.yaml` desta skill

The hadolint default **disproves code that these conventions require to be written**. The `DL3008` rule requires version pin on each apt package (`apt-get install curl=7.88.1-10`), and `DL3018` does the same for apk. This skill asks for pinning of the **base image**, not of each package on the system — pinning package by package breaks the build with each security update to the distro's repository.

Without this configuration, the gate becomes noise and people stop looking at it.

```yaml
# .hadolint.yaml
ignored:
  - DL3008   # version pin per apt package — the skill pins the base image
  - DL3018   # ditto for apk

failure-threshold: warning

trustedRegistries:
  - docker.io
  - ghcr.io
```

`failure-threshold: warning` makes the command exit with code ≠ 0 in warnings and errors, letting `info` through. With this config, a Dockerfile written according to this skill exits with **exit 0**, and one that uses `latest` + `CMD` in shell form is failed — which is exactly the desired calibration.

## Level 2 — Build

```bash
docker build -t "$PROJ:validacao" .
```

The build **is** the test for this level. There is no subtlety: if you don't build it, nothing else matters and the gate stops here.

It's worth running without `--no-cache` on a daily basis (quickly) and with `--no-cache` before publishing (it proves that the build is reproducible from scratch, and not that there is a cached layer hiding a `apt-get` that no longer works).

## Level 3 — Image inspection

Here the gate checks whether the constructed image actually has the properties that Parts 1 and 2 of the skill prescribe. Note that it's all `inspect` and `history` — no commands executed *inside* the container, which makes this level work the same in distroless.

| Criterion | Command | Fail when |
| --- | --- | --- |
| non-root | `docker inspect --format '{{.Config.User}}' "$IMG"` | vazio, `root` ou `0` |
| exec form | `docker inspect --format '{{json .Config.Entrypoint}} {{json .Config.Cmd}}' "$IMG"` | contains `/bin/sh -c` |
| layered secret | `docker history --no-trunc "$IMG"` | home with `password\|secret\|token\|api[_-]?key` |
| pinnate base | `grep -E '^FROM .*(:latest\|^FROM [^:]+$)' Dockerfile` | there is `:latest` or missing tag |
| size | `docker image inspect --format '{{.Size}}' "$IMG"` | — **just let me know** |
| healthcheck | `docker inspect --format '{{.Config.Healthcheck}}' "$IMG"` | — **just let me know** |

The last two warn instead of disapproving because they have no objective answer. "Large image" depends on the language — 69 MB is great for Node and terrible for Go. `HEALTHCHECK` is strongly recommended, but there are legitimate cases without it (batch job, sidecar). Failing subjective criteria trains people to ignore the gate.

`{{.Config.User}}` deserves attention: **empty means root.** This is the most common case of failure, because there is nothing apparent wrong in the Dockerfile — there is only one line missing `USER`.

## Level 4 — Startup

```bash
docker compose -p "$PROJ" up -d --wait --wait-timeout 120
```

The `--wait` flag already implements "wait for all services to become healthy" natively. Don't reimplement this with a loop of `sleep` + `docker ps` — Compose does it better and respects the declared `condition:`.

But read the next section before trusting its result.

## Level 5 — Stability

**This is the heart of the gate.** `up -d` alone is a weak test, and not by little:

> A container in restart loop was validated with `up -d --wait`, which printed `Container api-1 Healthy` and returned **exit 0**. The container had `RestartCount=7` and `status=restarting`.

When a service does not declare `HEALTHCHECK`, `--wait` considers "started" to be sufficient. The container goes up, crashes, `restart:` lifts it back up, and Compose reports success. Without level 5, the gate approves an image that does not rotate.

```bash
for c in $(docker compose -p "$PROJ" ps -aq); do
  docker inspect --format '{{.Name}} restarts={{.RestartCount}} status={{.State.Status}}' "$c"
done
```

Criteria: **`RestartCount > 0` or `status != running` fails.**

A detail that saves debugging: `docker compose ps --format json` **does not expose `RestartCount`** — the field is simply not in the JSON (there are only `State`, `Health`, `ExitCode`). The counter only comes out via `docker inspect` in the container. Trying to read it through `compose ps` returns empty, which looks like "zero restarts" and makes the gate silently approve.

Wait ~30s before measuring. Restart loop needs time to manifest itself; measure immediately after the `up` picks up the container on first start, when it still appears healthy.

### Logs are auxiliary signal, not criterion

```bash
docker compose -p "$PROJ" logs --tail 200 | grep -Eic 'panic|fatal|traceback|MODULE_NOT_FOUND'
```

Useful for **explaining** the failure, bad for **detecting** the failure:

- the `--tail` window swallows the error — in a real check, `--tail 3` returned zero matches in a clearly broken container, because the error message was above the window; with `--tail 50` appeared
- The word list never covers all languages ​​and idioms
- healthy app can log the word "error" legitimately (false positive)

Use the logs to tell the user **why** it failed, after `RestartCount` has already told it **it** failed.

## Level 6 — Response

```bash
PORTA=$(docker compose -p "$PROJ" port api 3000)
curl -fsS -o /dev/null -w '%{http_code}\n' "http://${PORTA/0.0.0.0/localhost}"
```

Two built-in decisions:

- **Curl leaves the host, never inside the container** (`docker compose exec ... curl`). The skill tells you to build minimal images — distroless doesn't have a shell, and most slim images don't have `curl`. A gate that requires `curl` inside the container is asking you to degrade the image in order to validate it. Validation cannot require from the container what the skill prohibits placing in it.
- **Translate `0.0.0.0` to `localhost`.** `compose port` returns `0.0.0.0:60889`; `curl` in `0.0.0.0` works by accident in Linux and fails in other contexts. Substitution is what makes the command portable.

Use `port` to discover the mapping instead of assuming the port of `compose.yaml` — in an ephemeral port (`- "3000"` without left side) the host receives a random port, and it is precisely this way that avoids collision when the gate runs alongside the dev environment.

## Adapting to the project

Not every level applies to every project. Applying the entire list blindly fails correct projects.

| Nature of the project | Levels | Note |
| --- | --- | --- |
| HTTP Service | 1–6 | full case |
| Worker/consumer/cron | 1–5 | does not expose door; level 6 does not apply |
| CLI / job batch | 1–3 + exit code | **inverted criterion** |
| No `compose.yaml` | 1–3 | there is nothing to climb |

The CLI case reverses the success criterion: a batch job **must** finish. There, `status=exited` with `ExitCode=0` is approval, and a container that continues running would be suspicious. Without this exception, the gate fails every job that works.

```bash
docker run --rm "$PROJ:validacao"; echo "exit=$?"
```

## Common beginner mistakes

### "`down -v` has deleted the development bank"

It ran without isolated `-p`. Compose adopted the name of the directory — the same everyday project — and `-v` took the volume with the data along with it. Always `-p "$(basename "$PWD")-qa"`. Check with `docker volume ls` before and after: the list must be identical.

### "The gate failed but the Dockerfile is OK"

Door collision. A service already occupied the published port, `up` failed, and the message does not make it clear that the cause is environmental. Prefer ephemeral port (`- "3000"`) in validation scenario and discover mapping with `compose port`.

### "`up -d` passed but the application does not work"

Level 5 was missing. With `--wait` and without `HEALTHCHECK` declared, "started" counts as success and the restart loop goes unnoticed — proven, with `exit 0` and the word `Healthy` on the screen. Check `RestartCount`.

### "O healthcheck nunca fica healthy"

`start_period` too short for app boot time. During `start_period`, failures do not count as retry; If it ends before the app goes up, subsequent attempts burn `retries` and the service is marked unhealthy. See `docker-compose-practices.md`.

### "Hadolint complains about everything"

It ran without the `.hadolint.yaml` of this skill, or it set up the config in a path that the image does not read (`~/.config/hadolint.yaml` does not work in the container). Use explicit `--config` and confirm: if a Dockerfile that follows this skill does not exit with exit 0, the config is not being loaded.

### "Funciona no meu gate, falha no CI"

Build with local cache hiding a broken step. Run `docker build --no-cache` before publishing.
