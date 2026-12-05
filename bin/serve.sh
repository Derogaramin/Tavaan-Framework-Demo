#!/usr/bin/env bash
# سرور توسعهٔ Tavaan — php -S روی public/ (ساختار جدید.md، بخش ۱۰.۸/۱۵.۱).
# مصرف: bash bin/serve.sh [PORT]   (پیش‌فرض ۸۰۰۰)
set -e
cd "$(dirname "$0")/.."
PORT="${1:-8000}"

# یافتن PHP: اول روی PATH، سپس مسیر سندباکس.
PHP="$(command -v php || true)"
if [ -z "$PHP" ] && [ -x /home/z/my-project/bin/php ]; then
    PHP=/home/z/my-project/bin/php
fi
if [ -z "$PHP" ]; then
    echo "php یافت نشد — PHP 8.4+ را نصب کنید." >&2
    exit 1
fi

echo "Tavaan dev server → http://127.0.0.1:${PORT}  ($($PHP -v | head -1))"
echo "پایان با Ctrl+C. مسیرها: / /posts /posts/{slug} /about /admin /routes /health"
echo "سلامت: curl -sS http://127.0.0.1:${PORT}/health"
exec "$PHP" -S 127.0.0.1:"$PORT" -t public public/index.php
