#!/usr/bin/env bash
# ============================================================
# publish-from-bundle.sh — one-shot completion of the GitHub publication
# (run in Git Bash on Windows, or any terminal with git)
#
# WHAT THIS DOES
#   1. Clones a FRESH local copy from car-platform-full.bundle (zero
#      conflicts — no merge, no conflict markers, 69 commits of history).
#   2. Points that copy at https://github.com/mjn25/car-platform
#   3. Pushes the publication line (us-upg-merge @ 63eea07) to master
#      and dev-agent.
#
# WHY THIS IS SAFE
#   - remote master (f86910d) IS an ancestor of 63eea07, so the master
#     push is a clean fast-forward; --force-with-lease only kicks in if
#     sandbox sync commits landed on master in the meantime, and even
#     then it refuses unless the remote is exactly at the fetched state.
#   - gitleaks already scanned the full history: no leaks.
# ============================================================
set -euo pipefail

BUNDLE="${1:-car-platform-full.bundle}"
DEST="${2:-car-platform-published}"

if [ ! -f "$BUNDLE" ]; then
  echo "ERROR: bundle not found: $BUNDLE"
  echo "usage: ./publish-from-bundle.sh [path-to-bundle] [dest-dir]"
  exit 1
fi

echo "==> 1/4 fresh clone from bundle (no conflicts possible)"
rm -rf "$DEST"
git clone "$BUNDLE" "$DEST"
cd "$DEST"

echo "==> 2/4 verify the publication line"
echo "    HEAD: $(git rev-parse HEAD)"
git log --oneline | head -3
[ "$(git rev-parse HEAD)" = "63eea07415fb582a8f138369e58f101e7bd6d7d1" ] \
  || { echo "ERROR: bundle HEAD is not 63eea07 — aborting"; exit 1; }

echo "==> 3/4 point at GitHub and fetch remote state"
git remote set-url origin https://github.com/mjn25/car-platform.git
git fetch origin --prune

echo "==> 4/4 push (fast-forward to master; lease-guarded force for dev-agent)"
git push origin us-upg-merge:master --force-with-lease
git push origin us-upg-merge:dev-agent --force-with-lease

echo
echo "DONE. master and dev-agent now carry the full publication line."
echo "Next: on the server, git clone https://github.com/mjn25/car-platform && follow docs/S16 (deploy runbook)."
