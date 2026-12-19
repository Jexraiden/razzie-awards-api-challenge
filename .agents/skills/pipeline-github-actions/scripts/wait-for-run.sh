#!/usr/bin/env bash
# Wait for a commit run to appear, watch it to completion, and print the job table.
#
# Usage:
#   wait-for-run.sh -R owner/repo --sha <sha> [--workflow file.yml] [--event push] [--wait 300]
#   wait-for-run.sh -R owner/repo --id <run-id>
#
# Run with run_in_background: true. Exit with the run status (0 = success).
# Filter by headSha, never by time, to avoid missing an existing run.
set -euo pipefail

REPO="" SHA="" WF="" EVENT="" ID="" WAIT=300
while [ $# -gt 0 ]; do
  case "$1" in
    -R) REPO="$2"; shift 2 ;;
    --sha) SHA="$2"; shift 2 ;;
    --workflow) WF="$2"; shift 2 ;;
    --event) EVENT="$2"; shift 2 ;;
    --id) ID="$2"; shift 2 ;;
    --wait|--espera) WAIT="$2"; shift 2 ;;
    *) echo "unknown argument: $1" >&2; exit 2 ;;
  esac
done
[ -n "$REPO" ] || { echo "missing -R owner/repo" >&2; exit 2; }

if [ -z "$ID" ]; then
  [ -n "$SHA" ] || { echo "provide --sha or --id" >&2; exit 2; }
  # accepts a short SHA
  args=(run list -R "$REPO" --limit 30 --json databaseId,headSha,workflowName,event,status)
  [ -n "$WF" ] && args+=(--workflow "$WF")
  [ -n "$EVENT" ] && args+=(--event "$EVENT")
  start=$(date +%s)
  until ID=$(gh "${args[@]}" --jq "[.[] | select(.headSha | startswith(\"$SHA\"))][0].databaseId // empty" 2>/dev/null) && [ -n "$ID" ]; do
    if [ $(( $(date +%s) - start )) -ge "$WAIT" ]; then
      echo "no run for SHA $SHA within ${WAIT}s (workflow=${WF:-any} event=${EVENT:-any})."
      echo "Common causes: paths did not match, first repository push, or if: excludes the event. Try gh workflow run."
      exit 3
    fi
    sleep 5
  done
fi

echo "run $ID — https://github.com/$REPO/actions/runs/$ID"
set +e
gh run watch "$ID" -R "$REPO" --exit-status --interval 20 >/dev/null 2>&1
rc=$?
set -e

gh run view "$ID" -R "$REPO" --json workflowName,event,headSha,conclusion,jobs \
  --jq '"\(.workflowName) [\(.event)] \(.headSha[0:7]) → \(.conclusion)",
        (.jobs[] | "  \(.conclusion // .status | if . == "skipped" then "skipped (NOT TESTED)" else . end)\t\(.name)")'
exit $rc
