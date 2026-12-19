# Preflight — before the first run

Objective: Each item below is a first-run failure that has already happened and that a query would have prevented. Run what applies to the pipeline in question and provide the user with a report **ready × missing** before creating repository, writing secret or pushing.

## 1. GitHub: account, token and repository

| Check | Command | What to avoid |
|---|---|---|
| Token Scopes | `gh auth status` | 403 in `gh repo delete` (missing `delete_repo`), in workflow (`workflow`) |
| Account plan | `gh api user --jq .plan.name` | 422 when creating environment with required reviewers — in the **free** plan, reviewers, rulesets and branch protection **do not exist in private repository** |
| Visibility | `gh repo view owner/repo --json visibility,defaultBranchRef` | Same reason as above; and if the repository exists |
| Remote location | `git remote -v` | Push to wrong place / "no git remotes found" |
| Branch published | `git log --oneline origin/main..HEAD` | Thinking that the pipeline will run with commits that haven't even been uploaded |
| Rulesets | `gh api repos/owner/repo/rulesets` | Deploy bot blocked push (needs bypass for GitHub Actions) |

**Empty plan.** `.plan` is usually empty when the token does not have scope `user`/`read:user`. Empty means **unknown**, never "free". In this case: hand over `! gh auth refresh -h github.com -s read:user` and repeat, or ask the user for the plan. Until you know, treat reviewer/ruleset/branch protection in private repository as "possibly unavailable" and don't create anything that depends on them.

If the plan does not support what the workflow requires (e.g.: `environment` with reviewer), explain the limitation and alternatives to the user **before** creating anything — the `environment:` in the job continues to work, just without protection.

## 2. Required × Existing Credentials

```bash
# required by YAML
grep -rhoE '(secrets|vars)\.[A-Z0-9_]+' .github/workflows | sort -u
# existing (names/dates only)
gh secret list -R owner/repo
gh variable list -R owner/repo
```

`GITHUB_TOKEN` is automatic — it is not included in the list. If the workflow triggers another repository, the dispatch token (PAT) lives in the **source** repository and needs permission in the **destination**.

## 3. External dependencies — consult, don't assume

Use the credential that the pipeline will use (read from `.env` without printing, header via stdin). Examples of cases that have already failed:

**Terraform remote backend (HCP Terraform / Terraform Cloud)**
- Does the `cloud {}`/`backend "remote"` block organization exist for the token? `GET https://app.terraform.io/api/v2/organizations/<org>`
- Does the workspace exist and is `execution-mode` as expected? If the plan/apply runs in the runner, it needs to be `local`; in `remote`, the HCP tries to execute and does not have the variables.
```bash
TOK=$(sed -n 's/^TF_API_TOKEN=//p' .env | tr -d "\"'")
printf 'Authorization: Bearer %s\n' "$TOK" | curl -sS -H @- \
  https://app.terraform.io/api/v2/organizations/ORG/workspaces/WS | jq '.data.attributes["execution-mode"]'
```

**SSH key on cloud provider**
- Is there a key with the **exact name** that the pipeline is looking for (`data "..._ssh_key"`)?
- Does its fingerprint match that of the private key that goes into the secret?
```bash
# key in .env: the script derives the public and fingerprints without printing the private
python3 scripts/env-to-gh.py .env -R owner/repo --fingerprint SSH_PRIVATE_KEY
# key on file
ssh-keygen -y -f ~/.ssh/key | ssh-keygen -l -E md5 -f -
# compare with the provider's API listing (e.g. DigitalOcean GET /v2/account/keys)
```
If the derivation fails, the key has a broken passphrase or format — a pipeline does not run with a key with a passphrase. Report to the user; Don't try again another way.
If the registered name differs, prefer to adjust the pipeline variable rather than asking the user to rename it.

**Image Registry** — Does the image repository exist or will it be created on the first push? Is it public (without `imagePullSecret`)?

**DNS** — `dig +short host A` and `dig +short dominio CAA` if the pipeline issues certificate.

**Base / host image** — if the pipeline accesses server ports (SSH, 6443), remember that the image may come with an active host firewall (ufw in Ubuntu) in addition to the cloud firewall.

## 4. Placeholders

```bash
grep -rnE 'CONFIRM|CONFIRMAR|TODO|changeme|example|my-org' terraform/ ansible/ .github/ 2>/dev/null
```
Every external configuration value that was assumed is entered in the report as "confirm with user".

## 5. Report

```markdown
## Preflight — owner/repo

| Item | Status | Action |
|---|---|---|
| Repository | ✅ private, free plan | — |
| Environment with reviewer | ❌ not supported on plan | decide: continue without reviewer / make public |
| Secrets (5 required) | ⚠️ 3 of 5 | `! gh secret set X -R ...` |
| HCP Organization `foo` | ❌ does not exist for token | fix `versions.tf` |
| SSH key `project` in the cloud | ✅ fingerprint matches | — |
```
