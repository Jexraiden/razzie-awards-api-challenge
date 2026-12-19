#!/usr/bin/env bash
# Show failed job logs without colors or timestamps, filtered to relevant lines.
#
# Usage:
#   failure-log.sh -R owner/repo <run-id> [--context 12] [--all]
#
#   --all      print the full failed log without filtering; use when the filter finds nothing
#   --context  lines around each match (12 after and 3 before by default)
set -euo pipefail

REPO="" ID="" CONTEXT=12 ALL=0
while [ $# -gt 0 ]; do
  case "$1" in
    -R) REPO="$2"; shift 2 ;;
    --context|--contexto) CONTEXT="$2"; shift 2 ;;
    --all|--tudo) ALL=1; shift ;;
    *) ID="$1"; shift ;;
  esac
done
[ -n "$REPO" ] && [ -n "$ID" ] || { echo "usage: failure-log.sh -R owner/repo <run-id>" >&2; exit 2; }

# --log format: "<job>\t<step>\t<timestamp> <line>"
clean=$(gh run view "$ID" -R "$REPO" --log-failed \
  | perl -pe 's/\xEF\xBB\xBF//g; s/\e\[[0-9;]*m//g; s/\^\[\[[0-9;]*m//g' \
  | awk -F'\t' '
      { l=$3; sub(/^[0-9-]+T[0-9:.]+Z ?/, "", l) }
      # Discard echoed step scripts (##[group]Run ... ##[endgroup]); they are code, not output
      l ~ /^##\[group\]Run / { echoing=1; next }
      echoing && l ~ /^##\[endgroup\]/ { echoing=0; next }
      echoing { next }
      { printf "%s | %s | %s\n", $1, $2, l }')

if [ -z "$clean" ]; then
  echo "no failure log (run still in progress, canceled, or no failed jobs)."
  gh run view "$ID" -R "$REPO" | sed -n '/JOBS/,/ANNOTATIONS/p'
  exit 0
fi

if [ "$ALL" = 1 ]; then
  printf '%s\n' "$clean"
  exit 0
fi

pattern='error|denied|fail|unauthorized|forbidden|not found|timed? ?out|exit code|##\[error\]|fatal|panic|refused|no such'
errors=$(printf '%s\n' "$clean" | grep -E '##\[error\]' || true)
if [ -n "$errors" ]; then
  echo "== ##[error] lines"
  printf '%s\n' "$errors"
  echo
  echo "== context"
fi
output=$(printf '%s\n' "$clean" | grep -n -iE -B3 -A"$CONTEXT" "$pattern" || true)
if [ -z "$output" ]; then
  echo "(filter found nothing — last 60 lines)"
  printf '%s\n' "$clean" | tail -60
else
  printf '%s\n' "$output" | head -300
fi
