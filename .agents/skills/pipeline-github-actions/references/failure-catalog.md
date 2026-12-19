# Failure catalog

Real first-run failures, widespread. Search for the symptom (error text); the cause and fix often repeat across projects. When solving a new error that is not here, it is worth proposing to the user to add it.

Index: [GitHub and gh](#github-and-gh) · [Triggers and conditions](#triggers-and-conditions) · [Secrets and credentials](#secrets-and-credentials) · [Terraform](#terraform) · [Network and host](#network-and-host) · [Container and runner](#container-and-runner) · [Database](#database) · [Noise (no action required)](#noise-no-action-required)

## GitHub and gh

**`HTTP 403: Must have admin rights ... needs the "delete_repo" scope`**
- Cause: The `gh` token is not scoped.
- Fix: `! gh auth refresh -h github.com -s delete_repo` (user runs). Destructive action: Confirm again before executing.

**`422 ... Failed to create the environment protection rule ... billing plan supports the required reviewers`**
- Cause: required reviewers (and rulesets/branch protection) do not exist in the **private** repository on the free plan.
- Correction: user decision — continue without reviewer (`environment:` works, without protection), make the repository public or change plan. Update the documentation that the reviewer promises.
- Prevention: preflight (`gh api user --jq .plan.name`).

**`gh pr merge` / approval blocked**
- Cause: harness blocks merge without human review; GitHub doesn't let the author approve their own PR.
- Correction: deliver `! gh pr merge N --merge -R owner/repo`.

## Triggers and conditions

**Push done, no runs appeared**
- Causes: `paths` did not match (the change was only in the YAML of the workflow and the filter does not include the file itself); first push from newly created repository; branch outside the filter.
- Correction: `gh workflow run file.yml --ref main`; include the workflow in `paths`.

**"Run workflow" (dispatch) creates a run without any jobs**
- Cause: Jobs' `if:` only accept `push`/`pull_request`.
- Correction: include `github.event_name == 'workflow_dispatch'` in `if:`.

**Job `plan`/`lint` appears as `-`/`skipped` in a "green" run**
- Cause: the job has `if: github.event_name == 'pull_request'` and the test was by push/dispatch. It's not a failure — it's an **untested** path.
- Correction: open a test PR to exercise, or make apply repeat the gates. Never report how it "passed".

## Secrets and credentials

**`./.env:7: command not found: OPENSSH...` (when giving `source .env`)**
- Cause: Multiline PEM key without quotes. The shell executes each line — and prints parts of the key in error.
- Correction: `scripts/env-to-gh.py`. If the output leaks, recommend rotating the key.

**`unauthorized: incorrect username or password` on `docker/login-action`**
- Cause: wrong registry secret — different username than login, password instead of access token, space/line break pasted together.
- Correction: user rewrites (`! gh secret set DOCKERHUB_TOKEN -R ...`), confirm by date in `gh secret list`, then `gh run rerun <id> --failed`.

**Dispatch token: green source run, nothing happens at destination**
- Cause: PAT is missing, expired, or missing `Contents: write` in the target repository; `event-type` is different from `types:` than `repository_dispatch`.
- Correction: check the secret in the source repository and `types:` in the target workflow; trigger the target manually with `gh workflow run ... -f tag=<sha>` in the meantime.

## Terraform

**`terraform init` fails in seconds with remote backend (organization/workspace not found, or HCP trying to run remotely)**
- Cause: organization name was placeholder/supposed; workspace in `execution-mode: remote` when plan/apply runs in the runner.
- Correction: correct the name in the `cloud {}` block; change the workspace to `local` (`PATCH /workspaces/<id>` API or UI). Prevention: preflight.

**`Error: no ssh key found with name <x>` (SSH key data source)**
- Cause: key not registered with the provider, or registered under another name.
- Correction: user registers it (provide the **public** key: `ssh-keygen -y -f ~/.ssh/key`); if the name differs, adjust the variable (`gh variable set SSH_KEY_NAME --body <actual-name>`) and run again.

**Apply fails with `400 ... missing the following required fields` on a resource that the plan showed as `~ update in-place`**
- Cause: provider drift — the state/provider produces a diff (e.g. empty `settings {}` block) that the API refuses. The PR plan already showed it, and it was treated as "harmless".
- Correction: `lifecycle { ignore_changes = [<atributo>] }` (or correct the attribute), plan needs to return to `No changes`. Rule: unexpected diff in plan blocks the merge.

## Network and host

**Timeout on `nc -z IP 6443` (or other port) from the runner, while 22 works; repeat the same on rerun**
- Cause: host firewall active in the base image (ufw on Ubuntu from some providers only allows SSH), in addition to the cloud firewall. Ports 80/443 can work through NAT from K3s/ingress itself and mask the problem.
- Diagnosis: temporary block printing `ss -ltnp`, `ufw status`, runner IP vs created rule, cloud firewall rules.
- Correction (user decision): release the port in ufw via configuration (Ansible) or disable ufw and trust the cloud firewall.

**`Permission denied (publickey)` when accessing the server locally**
- Cause: wrong key / agent without identity.
- Correction: `ssh -i ~/.ssh/<pipeline-key> ...`.

## Container and runner

**`Permission denied (os error 13)` in `node_modules`/volume when running inside devcontainer in the runner; `postCreateCommand ... failed`**
- Cause: On Linux runner, the devcontainer CLI remaps the container user uid to the runner uid (1001); volumes created before with uid 1000 are inaccessible. Does not appear on macOS.
- Correction: in the CI, `devcontainer up --workspace-folder . --update-remote-user-uid-default off` before the command. Do not change `updateRemoteUserUID` into `devcontainer.json` (breaks developer Linux hosts). `chown` just shifts the error.

**Local Python with SSL certificate error when calling API**
- Cause: Python without CA bundle on macOS.
- Fix: Use `curl`.

## Database

**`ERROR: permission denied for schema public` in migration**
- Cause: PostgreSQL 15+ — schema `public` belongs to the database owner and users created by the provider's API do not have `CREATE`.
- Correction: `GRANT USAGE, CREATE ON SCHEMA public TO <usuario_app>;` idempotently in the configuration (Ansible/Terraform), executed with the admin user (credentials via env + `::add-mask::`).

## Noise (no action required)

- `Node.js 20 actions are deprecated` — action runtime warning; write it down as a follow-up update.
- `Failed to remove http...extraheader` in post-checkout after workspace `chown` — side effect of `chown`; harmless.
