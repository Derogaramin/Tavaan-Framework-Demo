# Backlog مغایرت‌های مستندات — DOCS-BACKLOG

> مغایرت‌های کد/مستندات + موارد ناقص/قدیمی/مفقود Tavaan-Docs. به‌روزرسانی کامل مستندات اجباری نیست؛ ثبت در این فایل کافی است.

---

## مغایرت‌های سراسری (فاز ۰)

### DOC-STATE-001 — وضعیت مخزن واقعی vs توصیف درخواست
- نوع: [x] مغایر
- یافتهٔ کد (رفتار واقعی، origin/main f69abbf): ۴۵۳/۴۵۳ سبز، ۱۱۷ okUnit، موتورها چندفایلی (۱۱۲ unit dir). مهاجرت ۱۰۴ موتور در نشست قبلی (commit 8234995) انجام + ۴۴ قرمز/۴ نقص رفع شد.
- توصیف درخواست: ۲۴۵/۲۴۵ → ۱۰۴ مهاجرت → ۴۴ قرمز/۴ نقص، migrate_engine.php+lint.sh موجود.
- تصمیم: وضعیت واقعی مبنا. «اولویت فوری ۴۴ قرمز» از قبل رفع شده بود. توصیف درخواست از وضعیت پیش از رفع نشست قبلی است.
- وضعیت: [x] بروزرسانی شد (در REWRITE-LOG)

### DOC-STATE-002 — local stale در شروع مکالمهٔ ۱
- نوع: [x] مغایر
- یافته: local در شروع روی 4357336 (stale، ۱۸۸ سبز، ۷ okUnit، تک‌فایلی) بود؛ origin روی f69abbf (۴۵۳ سبز، ۱۱۷ okUnit، چندفایلی). نخستین بازنویسی گروه ۱ روی stale اعمال شد سپس به f69abbf منتقل گردید (commit 499697c).
- توضیح برای مستندسازی: در شروع هر مکالمه `git fetch + git reset --hard origin/main` برای هم‌سازی local با واقعیت ضروری است.
- وضعیت: [x] بروزرسانی شد

### DOC-MANIFEST-002 — ۱۲۴ مانیفست vs ۱۱۴ فایل موتور
- نوع: [x] ناقص
- یافته: ۱۲۴ مانیفست در manifests/ اما ~۱۱۴ فایل *Engine.php. ~۱۰ مانیفست بدون فایل موتور (هماهنگ‌کننده/سرویس).
- وضعیت: [ ] در انتظار بررسی دقیق

### DOC-DOCS-ACCESS-003 — دسترسی به Tavaan-Docs
- نوع: [x] ناقص
- یافته: API GitHub برای repos/Derogaramin/Tavaan-Docs پاسخ خالی 반환 کرد. مسیر واقعی DOC-ENG-*ها هنوز تأیید نشده.
- تصمیم: کد منبع حقیقت رفتار است؛ مستندات مرجع قصد. در مکالمه‌های بعدی با clone/web ثبت شود.
- وضعیت: [ ] در انتظار

---

## گروه ۱ — Core Utility (مکالمهٔ ۱ — انجام شده، امتیاز ۹.۰/۱۰)

### DOC-ENG-052 — StringEngine (src/Engines/str/)
- نوع: [x] مغایر جزئی
- یافتهٔ کد: extends AbstractEngine؛ digit maps consts؛ truncate guard `\ValueError`؛ empty-needle → PHP-native.
- توضیح: سند باید семанتیک empty-needle را به‌روز کند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-053 — ArrayEngine (src/Engines/arr/)
- نوع: [x] ناقص
- یافته: extends AbstractEngine؛ shared traverse helper؛ first/last via reset/end.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-054 — NumberEngine (src/Engines/number/)
- نوع: [x] مغایر جزئی
- یافته: extends AbstractEngine؛ clamp کانونیک؛ between inclusive.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-055 — DateEngine (src/Engines/date/)
- نوع: [x] مغایر
- یافته: extends AbstractEngine؛ diffDays اعتبارسنجی ISO (createFromFormat + getLastErrors با محافظ is_array) + استثنای typed.
- توضیح: مستندات باید الگوی خطای diffDays را به‌روز کند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-059 — MathEngine (src/Engines/math/)
- نوع: [x] مغایر
- یافته: extends AbstractEngine؛ clamp delegate به Number؛ sum/average رد غیرعددی.
- توضیح: مستندات باید رفتار sum/average را به‌روز کند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-060 — JsonEngine (src/Engines/json/)
- نوع: [x] ناقص
- یافته: extends AbstractEngine؛ JSON_THROW_ON_ERROR یکپارچه؛ decodeObject $flags.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-061 — XmlEngine (src/Engines/xml/)
- نوع: [x] مغایر
- یافته: LIBXML_NONET روی هر دو parse؛ depth cap 256؛ libxml_clear_errors؛ saveXML failure → استثنا؛ snippet ۲۰۰-char در context.
- توضیح: مستندات باید پرچم‌های libxml + depth cap را ذکر کنند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-119 — ClockEngine (src/Engines/clock/)
- نوع: [x] ناقص
- یافته: extends AbstractEngine؛ constructor `?\DateTimeZone`؛ doShutdown unfreeze + reset TZ؛ useTimezone اعتبارسنجی.
- وضعیت: [x] بروزرسانی شد

### DOC-FOLLOWUP-001 — XmlEngine decode snippet (MEDIUM)
- نوع: [ ] در انتظار
- یافته: `XmlEngine::decode` در exception context از `['length'=>…, 'snippet'=>substr($xml,0,200)]` استفاده می‌کند؛ ۲۰۰ کاراکتر payload خام ممکن است در ورودی غیرمطمئن secret داشته باشد.
- اولویت: MEDIUM (بهبود نسبت به payload کامل قبلی؛ فقط reachable از context() نه getMessage).
- راه‌حل پیشنهادی: redact یا حذف snippet وقتی decode در خط لولهٔ ورودی غیرمطمئن به‌کار می‌رود.
- وضعیت: [ ] در انتظار (پیگیری در گروه‌های بعدی هنگام اتصال XmlEngine به ورودی کاربر)

---

## گروه ۲ — IO & Filesystem (مکالمهٔ ۲ — انجام شده، امتیاز ۹.۰/۱۰)

### DOC-ENG-006 — FileEngine (src/Engines/file/)
- نوع: [x] مغایر
- یافته: extends AbstractEngine (boilerplate حذف)؛ PathGuard جدید (realpath + رد symlink-escape + allowSymlinks=false)؛ atomic write (tmp هم‌ dir + rename + re-verify)؛ mkdir 0755؛ scandir raises؛ Factory از config.
- توضیح: مستندات باید PathGuard + قرارداد safePath + allowSymlinks را مستند کنند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-007 — StreamEngine (src/Engines/stream/)
- نوع: [x] ناقص
- یافته: mode allowlist (r/r+/w/w+/a/a+/x/x+/c/c+)؛ try/finally cleanup؛ StreamEngineException.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-008 — HttpClientEngine (src/Engines/httpclient/)
- نوع: [x] مغایر
- یافته: NetworkGuard جدید (A+AAAA resolution + per-IP FILTER_FLAG_NO_PRIV_RANGE|NO_RES_RANGE + CURLOPT_RESOLVE pinning + per-hop re-pin) — بستن SSRF/DNS-rebinding/IPv6. `file://` حذف. SSL verify peer/host=2. redirect-cap reachable. CRLF header-injection رد. allowLoopback=false. URL redaction (strip user:pass@/query).
- توضیح: مستندات باید قرارداد امنیتی URL + allowLoopback + الگوی redirect را به‌روز کنند.
- **dependsOn اصلاح شد:** `["engine.stream"]` → `[]` (هم در کد هم manifests/engine-8-http-client.json).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-009 — ProcessEngine (src/Engines/process/)
- نوع: [x] مغایر
- یافته: redact command (basename + argc، بدون arg strings) در message AND context؛ try/finally برای pipes + proc_close؛ timeout drains pipes.
- توضیح: مستندات باید الگوی redaction + امنیت فرمان را مستند کنند.
- **dependsOn اصلاح شد:** `["engine.stream"]` → `[]` (هم در کد هم manifests/engine-9-process.json).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-010 — ArchiveEngine (src/Engines/archive/)
- نوع: [x] مغایر
- یافته: per-entry name validation (rejects `..`/leading-slash/backslash/control)؛ zip-bomb caps (MAX_ENTRIES=10000, MAX_ENTRY_SIZE=256MiB, MAX_TOTAL=512MiB, MAX_RATIO=100)؛ symlink entries skip؛ ArchiveEngineException.
- توضیح: مستندات باید قرارداد امنیتی extraction را مستند کنند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-011 — ImageEngine (src/Engines/image/)
- نوع: [x] مغایر
- یافته: dimension cap (MAX_PIXELS=50M, MAX_DIM=20000) قبل از decode؛ memory budget check؛ `@imagecreatefromstring`+false؛ ImageEngineException.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-012 — UploadEngine (src/Engines/upload/)
- نوع: [x] مغایر
- یافته: `is_uploaded_file` guard **ابتدا** (قبل از assertSize/assertMime)؛ `move_uploaded_file`؛ `filesize` نه client size؛ `finfo_file` MIME cross-check؛ deny-list گسترده (php5/7/8, phtm, shtml, cgi, pl, py, asp, aspx, jsp, user.ini) + double-ext؛ UploadProfile VO؛ UploadEngineException.
- توضیح: مستندات باید قرارداد امنیتی upload + UploadProfile را مستند کنند.
- **dependsOn اصلاح شد:** `["engine.file","engine.image"]` → `["engine.file"]` (هم در کد هم manifests/engine-12-upload.json).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-013 — CookieEngine (src/Engines/cookie/)
- نوع: [x] مغایر
- یافته: assertPath (reject `;`,`,`,whitespace) + assertDomain (FILTER_VALIDATE_DOMAIN|HOSTNAME + reject `;,\r\n`)؛ CookieProfile VO (Secure/HttpOnly/SameSite=Strict default)؛ HMAC sign/verify (hash_hmac sha256 + hash_equals)؛ CookieEngineException.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-057 — SlugEngine (src/Engines/slug/)
- نوع: [x] ناقص
- یافته: constructor-inject StringEngine (DI، حذف static coupling)؛ TRANSLIT const.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-058 — UrlEngine (src/Engines/url/)
- نوع: [x] ناقص
- یافته: parseStrict (scheme allowlist + host validation)؛ isSafeRedirect (open-redirect helper)؛ PHP_QUERY_RFC3986؛ UrlEngineException.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-120 — UlidEngine (src/Engines/ulid/)
- نوع: [x] ناقص
- یافته: strpos !== false guard؛ UlidEngineException؛ CSPRNG random_bytes.
- وضعیت: [x] بروزرسانی شد

### DOC-FOLLOWUP-002 — FileEngine TOCTOU روی read path (MEDIUM)
- نوع: [ ] در انتظار
- یافته: `safePath()` canonicalize می‌کند سپس caller بعداً باز می‌کند؛ پنجرهٔ TOCTOU بین realpath check و file op روی read/delete/append (write path با post-rename re-verify محافظت شده). فقط روی root مشترک (default `/tmp`) واقعی است.
- راه‌حل پیشنهادی: `openat()`-style descent با `O_NOFOLLOW` هر component، یا re-run realpath در flock روی root مشترک.
- وضعیت: [ ] در انتظار (پیگیری در گروه‌های بعدی)

### DOC-FOLLOWUP-003 — ArchiveEngine OPSYS_UNIX-only symlink check (MEDIUM)
- نوع: [ ] در انتظار
- یافته: `isSymlinkEntry` فقط برای `OPSYS_UNIX` mode bits فعال است؛ در PHP/Linux فعلاً امن (non-Unix symlink به‌صورت فایل متنی extract می‌شود نه symlink واقعی).
- راه‌حل پیشنهادی: post-extraction `is_link()` containment check برای هر entry.
- وضعیت: [ ] در انتظار

### DOC-FOLLOWUP-004 — HttpClientEngine IPv6 bracketing در buildResolveLines (LOW)
- نوع: [ ] در انتظار
- یافته: `host:port:ip` line برای IPv6 ip براکت‌بندی نمی‌شود (`example.com:443:2001:db8::1`). تأیید تجربی: curl fail-closes (نه DNS fallback) → **بای‌پس امنیتی نیست**. فقط robustness (ممکن است IPv6-only legit hosts spurious fail کنند).
- راه‌حل پیشنهادی: `$ip = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? "[$ip]" : $ip;`.
- وضعیت: [ ] در انتظار (robustness polish)
