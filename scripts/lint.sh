#!/usr/bin/env bash
# اسکریپت lint پروژه (فاز ۵) — بررسی نحوی تمام فایل‌های PHP.
# مصرف: bash scripts/lint.sh [php-binary]
set -euo pipefail
cd "$(dirname "$0")/.."
PHP="${1:-/home/z/my-project/bin/php}"
bad=0
while IFS= read -r -d '' f; do
  out=$("$PHP" -l "$f" 2>&1)
  if ! echo "$out" | grep -q 'No syntax errors detected'; then
    echo "✗ $f"
    echo "$out" | head -2
    bad=$((bad+1))
  fi
done < <(find . -name '*.php' -not -path './refs/*' -not -path './vendor/*' -print0)
if [ "$bad" -eq 0 ]; then
  echo "✓ همهٔ فایل‌های PHP بدون خطای نحوی"
else
  echo "✗ $bad فایل با خطای نحوی"
  exit 1
fi
