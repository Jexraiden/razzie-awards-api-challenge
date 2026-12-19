# `gh` Commands — Quick Reference

Commands already used in real pipelines. `-R owner/repo` in all when there is more than one repository in play — forgetting `-R` and querying the wrong repository is an easy mistake in cross-repo flow.

## Repository

```bash
gh repo create owner/repo --private              # create an empty repository
git remote add origin git@github.com:owner/repo.git && git push -u origin main
gh repo list --limit 500 --json nameWithOwner,visibility \
  --jq '.[] | select(.nameWithOwner|test("name";"i"))'   # find (don't use grep in JSON)
gh api repos/owner/repo/rulesets                 # branch rulesets
```

Delete repository is user: delivered `! gh repo delete owner/repo --yes` (requires scope `delete_repo`: `! gh auth refresh -h github.com -s delete_repo`).

## Secrets and variables

```bash
gh secret list -R owner/repo                     # names + update date
gh variable list -R owner/repo
gh variable get NAME -R owner/repo
printf '%s' "$VALUE" | gh secret set NAME -R owner/repo     # value via stdin, never as an argument
gh variable set NAME -R owner/repo --body value
```

For an entire `.env`: `scripts/env-to-gh.py`.

## Cross-repository dispatch token (PAT fine-grained)

`GITHUB_TOKEN` from one run is only valid in the repository itself — to trigger `repository_dispatch` in another, a PAT is required. Creating a token is up to the user; deliver the pre-filled URL (it only checks and chooses the destination repository):

```
https://github.com/settings/personal-access-tokens/new?name=<name>&description=<url-encoded-text>&target_name=<owner>&expires_in=90&contents=write
```

Minimum permission: **Contents: Read and write** on the target repository only. Then: `! gh secret set TOKEN_NAME -R owner/source-repo`.

## Trigger a workflow

```bash
gh workflow list -R owner/repo
gh workflow run file.yml -R owner/repo --ref main
gh workflow run deploy.yml -R owner/repo -f tag=<sha>       # with input
gh pr create --base main --head my-branch --title "..." --body "$(cat <<'EOF'
...
EOF
)"
```

## Find the run

```bash
SHA=$(git rev-parse HEAD)
gh run list -R owner/repo --json databaseId,headSha,event,workflowName,status \
  --jq ".[] | select(.headSha==\"$SHA\")"
gh run list -R owner/repo --workflow deploy.yml --event repository_dispatch --limit 3
```

Filter by SHA, not time. To wait for it to appear and follow: `scripts/wait-for-run.sh`.

## Monitor

```bash
gh run watch <id> -R owner/repo --exit-status --interval 20 >/dev/null 2>&1; echo "exit=$?"
gh run view <id> -R owner/repo | sed -n '/JOBS/,/ANNOTATIONS/p'          # job summary
gh run view <id> -R owner/repo --json jobs --jq '.jobs[] | "\(.name): \(.conclusion)"'
gh pr checks N -R owner/repo
```

`gh run watch` blocks: run with `run_in_background: true`.

## Logs

```bash
gh run view <id> -R owner/repo --log-failed | sed 's/\x1b\[[0-9;]*m//g' | cut -f3- \
  | grep -n -iE -B2 -A12 'error|denied|fail|unauthorized|exit code|##\[error\]'
gh run view <id> -R owner/repo --log | grep -E 'Apply complete|Plan:|PLAY RECAP|rolled out' -A2
gh run view <id> -R owner/repo --log | sed -n '/::group::diagn/,/::endgroup::/p'
```

Or `scripts/failure-log.sh`.

## Rerun

```bash
gh run rerun <id> -R owner/repo --failed      # only jobs that failed (external cause corrected)
gh run rerun <id> -R owner/repo               # entire run
```

## PR and merge

```bash
gh pr view N -R owner/repo --json state,mergedAt,mergeCommit
gh pr view N --json files --jq '.files[].path'
```

Merge is from user: `! gh pr merge N --merge -R owner/repo`. GitHub doesn't let the author approve their own PR — a review made by a subagent becomes a comment (`gh pr comment`), not approval.

## External verification

```bash
curl -sS -o /dev/null -w '%{http_code} ssl_verify=%{ssl_verify_result}\n' https://host/
curl -sS https://host/api/health
echo | openssl s_client -connect host:443 -servername host 2>/dev/null | openssl x509 -noout -issuer -enddate
nc -z -G 5 IP 22 && echo open || echo closed        # macOS: -G timeout
dig +short host A
```
