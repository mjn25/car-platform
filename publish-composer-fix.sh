#!/usr/bin/env bash
# ============================================================
# publish-composer-fix.sh — تحویل یک‌کامیتیِ اصلاح composer (8c220f9)
# روی دستگاه خودتان اجرا کنید (ویندوز: Git Bash، یا هر ترمینال دارای git)
#
# کاری که می‌کند:
#   1. از car-platform-full.bundle یک کلونِ تمیز می‌سازد (تعارض ساختاراً ممکن نیست)
#   2. HEAD را با 8c220f99c48fe560aa7ece6fb487bec333f652f7 تأیید می‌کند
#      (اگر باندل قدیمی باشد، همین‌جا امناً متوقف می‌شود)
#   3. به github.com/mjn25/car-platform وصل و remote را fetch می‌کند
#   4. با گاردِ «ancestor» چک می‌کند که remote جلو نزده، بعد push می‌کند:
#        composer-l13-fix:master      (fast-forward تمیز از 75f09ff)
#        composer-l13-fix:dev-agent   (fast-forward تمیز از f319bf7)
#      هیچ forceی به‌کار نمی‌رود؛ اگر remote جلوتر زده باشد اسکریپت توقف می‌کند.
# ============================================================
set -euo pipefail

BUNDLE="${1:-car-platform-full.bundle}"
DEST="${2:-car-platform-delivered}"
FULL_SHA="8c220f99c48fe560aa7ece6fb487bec333f652f7"

[ -f "$BUNDLE" ] || { echo "ERROR: bundle not found: $BUNDLE"; exit 1; }

echo "==> 1/4 clone from bundle (conflict-free)"
rm -rf "$DEST"
git clone "$BUNDLE" "$DEST"
cd "$DEST"
git checkout composer-l13-fix 2>/dev/null || git checkout -b composer-l13-fix origin/composer-l13-fix

echo "==> 2/4 verify HEAD"
echo "    HEAD = $(git rev-parse HEAD)"
[ "$(git rev-parse HEAD)" = "$FULL_SHA" ] || {
  echo "ERROR: bundle is stale (expected $FULL_SHA) — re-download from the sandbox"
  exit 1
}

echo "==> 3/4 connect to GitHub and fetch remote state"
git remote set-url origin https://github.com/mjn25/car-platform.git
git fetch origin --prune

echo "==> 4/4 push (clean fast-forward, no force)"

if git merge-base --is-ancestor origin/master composer-l13-fix; then
  git push origin composer-l13-fix:master
else
  echo "WARNING: origin/master has moved past the bundle line — NOT pushing master."
  echo "Report this back to the agent for a fresh bundle."
  exit 1
fi

if git rev-parse --verify --quiet origin/dev-agent >/dev/null 2>&1; then
  if git merge-base --is-ancestor origin/dev-agent composer-l13-fix; then
    git push origin composer-l13-fix:dev-agent
  else
    echo "NOTE: origin/dev-agent moved on; skipped dev-agent push (master is done)."
  fi
fi

echo
echo "DONE — master is now at 8c220f9: composer.lock regenerated for"
echo "Laravel 13.46.0 by real dependency resolution (composer update),"
echo "n_t18 CSRF assertion updated; suite 532 green (40,843 assertions)."
echo
echo "To sync your local vendor with the new lock:"
echo "    composer install && composer validate"
