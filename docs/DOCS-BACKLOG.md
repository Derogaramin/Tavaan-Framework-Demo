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

---

## گروه ۳ — Cache & Queue & Event (مکالمهٔ ۳ — انجام شده، امتیاز ۸.۸/۱۰)

### DOC-ENG-063 — FileCacheDriverEngine (src/Engines/filecachedriver/)
- نوع: [x] مغایر
- یافته: factory wires FileEngine (boot+inject)؛ JSON_THROW_ON_ERROR؛ single-pass get/has؛ flush narrowed to FileNotFound؛ gc() (LRU by mtime)؛ key→path sha256 (traversal-safe)؛ isHealthy file!==null.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-064 — ApcuCacheDriverEngine (src/Engines/apcucachedriver/)
- نوع: [x] مغایر
- یافته: namespace prefix `tavaan:cache:`؛ isHealthy=`apcu_enabled()`؛ key validation (reject control chars)؛ keyHash در context؛ namespaced flush.
- توضیح: مستندات باید قرارداد namespace + flush (global APCu fallback) را مستند کنند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-065 — RedisCacheDriverEngine (src/Engines/rediscachedriver/)
- نوع: [x] مغایر
- یافته: symmetric serialization (`{"v":...}` envelope، type-preserving)؛ auth/TLS/db/persistent در ctor؛ doShutdown close؛ isHealthy ping-if-connected؛ key validation (RESP injection prevention)؛ exception message clean (no `$e->getMessage()`، context only).
- توضیح: مستندات باید قرارداد امنیتی Redis (auth/TLS) + envelope serialization را مستند کنند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-066 — MemoryCacheDriverEngine (src/Engines/memorycachedriver/)
- نوع: [x] مغایر
- یافته: maxItems cap + LRU eviction؛ TTL≤0=expire-immediately (PSR-16)؛ single-pass get؛ gc()؛ **survival vital→non-vital** (in-memory).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-067 — QueueEngine (src/Engines/queue/)
- نوع: [x] مغایر
- یافته: visibility timeout/lease در `pop(float $vt=30)` + auto-requeue on expiry (lazy)؛ retry enforces maxAttempts→QueueEngineException؛ **survival vital→non-vital** (in-memory).
- توضیح: مستندات باید at-least-once-with-visibility semantics + محدودیت in-memory را مستند کنند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-068 — WorkerEngine (src/Engines/worker/)
- نوع: [x] مغایر
- یافته: jobTimeoutSeconds (pcntl_alarm/SIGALRM guard)؛ Queue lease (no double-execution)؛ dead-letter cap (1000) + clearDeadLetters + resetStats؛ sanitized dead-letter (class+code+truncated msg)؛ `?callable` backoff.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-069 — SchedulerEngine (src/Engines/scheduler/)
- نوع: [x] مغایر
- یافته: exception isolation (try/catch per task + lastFailures)؛ maxTasks cap؛ interval<1 rejected؛ reentrancy guard (snapshot).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-070 — OutboxEngine (src/Engines/outbox/)
- نوع: [x] مغایر
- یافته: honest docblock (in-memory buffer، نه transactional)؛ relay(callable)؛ idempotencyKey (reject dup)؛ gc(float)؛ maxRecords cap.
- توضیح: مستندات باید صراحتاً بیان کنند این in-memory buffer است، نه outbox تراکنشی واقعی (نیاز به engine.database در گروه ۴).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-071 — EventBusEngine (src/Engines/eventbus/)
- نوع: [x] مغایر
- یافته: exception isolation (try/catch per listener + lastFailures)؛ dispatched LRU ring (100k cap)؛ type validation؛ recursion guard (reentrant same-type skip)؛ `auto-` prefixed ids؛ **survival vital→non-vital**.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-072 — EventDispatcherEngine (src/Engines/eventdispatcher/)
- نوع: [x] مغایر
- یافته: factory fixed (boots bus+store+outbox، no TypeError)؛ atomicity (store-first canonical id → outbox → bus، resilient)؛ relay()؛ unified id space (dropped local seq)؛ type validation؛ **dependsOn += engine.outbox** → `["engine.outbox","engine.event-bus","engine.event-store"]`؛ **survival vital→non-vital**.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-073 — EventStoreEngine (src/Engines/eventstore/)
- نوع: [x] مغایر
- یافته: honest docblock (in-memory append-only buffer، نه "پایدار/persistent")؛ version+schemaVersion؛ type validation؛ aggregateId+stream()؛ replay(since, applier).
- توضیح: مستندات باید صراحتاً بیان کنند in-memory است (persistence به engine.database در گروه ۴ موکول شد).
- وضعیت: [x] بروزرسانی شد

### DOC-FOLLOWUP-005 — APCu حذف از tavaanTestStack boot (LOW)
- نوع: [ ] در انتظار
- یافته: `apcu_enabled()===false` در CLI بدون `enable_cli` کل stack را قرمز می‌کرد؛ APCu از boot stack حذف شد اما با آزمون عملکردی مستقل پوشش داده شد. backend-dependent + non-vital.
- وضعیت: [ ] در انتظار (هنگام اتصال APCu به stack واقعی)

### DOC-FOLLOWUP-006 — RedisCache isHealthy unreachable-path تست‌شدنی نیست (LOW)
- نوع: [ ] در انتظار
- یافته: probe code موجود (`try{ping}catch{false}`، فقط وقتی متصل) اما بدون سرور Redis یا `\Redis` mock قابل تزریق (property private) قابل exercise نیست. symmetric serialization بدون سرور تست شد (encodeValue/decodeValue envelope).
- راه‌حل پیشنهادی: extract `redis()` به قابل‌تزریق (interface + mock) یا تست integration با Redis testcontainer.
- وضعیت: [ ] در انتظار

### DOC-FOLLOWUP-007 — Worker SIGALRM، handler قبلی را بازنمی‌گرداند (MEDIUM)
- نوع: [ ] در انتظار
- یافته: `WorkerEngine::runGuarded` SIGALRM handler را روی `SIG_DFL` restore می‌کند نه handler قبلی. اگر host-app SIGALRM handler خودش را ثبت کرده باشد، Worker آن را clobber می‌کند. مستقیماً قابل exploit نیست اما machinery alarm app را می‌شکند.
- راه‌حل پیشنهادی: `$prev = pcntl_signal_get_handler(SIGALRM); … @pcntl_signal(SIGALRM, $prev);` در finally.
- وضعیت: [ ] در انتظار

### DOC-FOLLOWUP-008 — RedisCache ctor ۷ پارامتر → RedisConfig VO (MEDIUM)
- نوع: [ ] در انتظار
- یافته: `RedisCacheDriverEngine` ctor ۷ پارامتر دارد (host/port/timeout/auth/tls/db/persistent) — در آستانهٔ rubric ≤۵ اما idiomatic PHP 8 با named args + defaults.
- راه‌حل پیشنهادی: extract `RedisConfig` value object (host/port/timeout/auth/tls/db/persistent) → ctor ۲ پارامتر `(RedisConfig $config, ...)`.
- وضعیت: [ ] در انتظار (polish)

### DOC-FOLLOWUP-009 — Redis context raw `$e->getMessage()` + Worker dead-letter unredacted payload (LOW)
- نوع: [ ] در انتظار
- یافته: RedisCache exception context شامل raw `error => $e->getMessage()` (Redis ext error string)؛ Worker dead-letter شامل `payload => $job['payload']` (unredacted). هر دو programmatic-only (نه HTTP-exposed) اما اگر app context را unredacted log کند ممکن است به log sink برسد.
- راه‌حل پیشنهادی: Redis — scrub به categorized error code؛ Worker — optional payload-redaction hook.
- وضعیت: [ ] در انتظار

---

## گروه ۳ — Cache/Queue/Event (مکالمهٔ ۳ — انجام شده)

### DOC-ENG-SURVIVAL-003a — اصلاح برچسب survival چهار موتورِ درون‌حافظه‌ای (vital → non-vital)
- نوع: [x] مغایر
- یافتهٔ کد: چهار موتور درون‌حافظه‌ای (آرایهٔ PHP، وضعیت فرّار) با برچسب `survival: vital` نادرست علامت‌گذاری شده بودند — «vital» برای موتوری که پس از پایان فرایند هیچ‌چیز بازمانده نمی‌کند نادرست است.
- تصحیح (هم در مانیفست کد و هم در JSON دیسک):
  - `engine.cache.memory` (۶۶): vital → non-vital
  - `engine.queue` (۶۷): vital → non-vital
  - `engine.event-bus` (۷۱): vital → non-vital
  - `engine.event-dispatcher` (۷۲): vital → non-vital
- ملاحظات: `volatile` به‌عنوان برچیش پیشنهادِ درخواست بود اما `src/Manifest/Check.php` فقط `['vital','non-vital']` را می‌پذیرد؛ بنابراین `non-vital` (تنها مقدار مجازِ صادقانه برای موتورِ فرّار) به‌کار رفت. شناسه‌های کاتالوگ (id/version/phase/group/number) برای هر ۱۱ موتور دست‌نخورده ماند.
- وضعیت: [x] بروزرسانی شد (کد + JSON دیسک همگام)

### DOC-ENG-DEPS-003a — وابستگی engine.outbox به EventDispatcher اضافه شد
- نوع: [x] مغایر
- یافتهٔ کد: `EventDispatcherEngine` الگوی Outbox را پیاده می‌کند (dispatch به Outbox می‌نویسد + relay) اما `dependsOn` فقط `engine.event-bus` و `engine.event-store` را اعلام می‌کرد — `engine.outbox` ناقص بود.
- تصحیح: `dependsOn: ["engine.outbox", "engine.event-bus", "engine.event-store"]` (هم کد، هم JSON دیسک). سازنده `?OutboxEngine $outbox = null` اضافه شد (اختیاری، سازگارِ پسروند با `new EventDispatcherEngine($bus, $store)`).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-063 — FileCacheDriverEngine (src/Engines/filecachedriver/)
- نوع: [x] مغایر
- یافتهٔ کد: factory شکسته (`new FileCacheDriverEngine()` بدون FileEngine → «file engine missing»); `?: '{}'` بازگشتِ خاموشِ JSON؛ get دو‌گذره؛ flush catch سراسری.
- تصحیح: factory FileEngine پیش‌فرض (root/dir_mode از config) می‌سازد+boot+تزریق؛ JSON_THROW_ON_ERROR → FileCacheDriverEngineException؛ get/has تک‌گذره؛ flush فقط FileNotFound؛ gc()؛ isHealthy: file !== null.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-064 — ApcuCacheDriverEngine (src/Engines/apcucachedriver/)
- نوع: [x] ناقص
- یافتهٔ کد: بدون پیشوندِ فضای‌نام؛ isHealthy همیشه true؛ کلید خام در context استثنا؛ اعتبارسنجی کلید نبود.
- تصحیح: پیشوند `tavaan:cache:`؛ isHealthy = `apcu_enabled()`؛ اعتبارسنجی کلید (ردِ کنترل‌کاراکتر) → ApcuCacheDriverEngineException؛ کلید هش‌شده در context؛ flush نام‌گذاری‌شده (apcu_cache_info) با بازگشتِ سراسری.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-065 — RedisCacheDriverEngine (src/Engines/rediscachedriver/)
- نوع: [x] مغایر
- یافتهٔ کد: سریال‌سازی نامتقارن (set JSON برای array/object، get رشتهٔ خام → نوع از دست می‌رفت); بدون auth/TLS/db/persistent؛ پیام استثنا $e->getMessage() را نشت می‌داد؛ doShutdown نبود؛ isHealthy همیشه true.
- تصحیح: پاکتِ متقارن `{"v":...}` (JSON_THROW both ways، حفظ نوع: int/float/string/bool/null/array)؛ auth/TLS/db/persistent در سازنده + redis()؛ doShutdown close؛ isHealthy ping فقط در صورت اتصالِ ازپیش‌باز (تنبل)؛ اعتبارسنجی کلید → RedisCacheDriverEngineException؛ پیام بدون الحاقِ $e->getMessage() (فقط در context).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-066 — MemoryCacheDriverEngine (src/Engines/memorycachedriver/)
- نوع: [x] مغایر
- یافتهٔ کد: بدون سقف اندازه؛ TTL 0 نامشخص؛ get دو‌گذره.
- تصحیح: `maxItems` (پیش‌فرض ۱۰۰۰۰) + LRU eviction (بر اساس expires سپس ترتیب درج)؛ TTL <= 0 = منقضی فوری (PSR-16، ذخیره نمی‌شود)؛ get تک‌گذره؛ gc().
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-067 — QueueEngine (src/Engines/queue/)
- نوع: [x] مغایر
- یافتهٔ کد: بدون visibility timeout/lease (دو کارگر همان کار را می‌گرفتند)؛ retry بدون اعمالِ maxAttempts.
- تصحیح: `pop(float $visibilityTimeout = 30)` اتمیکاً lease می‌کند؛ کارِ lease‌شده skip؛ auto-requeue در انقضای lease (lazy در pop)؛ `lease(id, vt)`؛ retry اعمالِ maxAttempts (`nextAttempts >= maxAttempts` → QueueEngineException) و lease را پاک می‌کند؛ at-least-once-with-visibility مستند.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-068 — WorkerEngine (src/Engines/worker/)
- نوع: [x] ناقص
- یافتهٔ کد: بدون job timeout؛ dead-letter بدون سقف/پاکسازی؛ علت خام در dead-letter؛ `?Closure` به‌جای `?callable`.
- تصحیح: `work(..., float $jobTimeoutSeconds = 30.0)` با pcntl_alarm + SIGALRM handler (در صورت دسترسی، وگرنه مستند)؛ pop با lease؛ سقف deadLetters (۱۰۰۰) + clearDeadLetters؛ resetStats؛ علتِ بهداشتی‌شده (کلاس + کد + پیامِ کوتاه‌شده)؛ `?callable`.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-069 — SchedulerEngine (src/Engines/scheduler/)
- نوع: [x] ناقص
- یافتهٔ کد: بدون ایزولاسیون خطا (یک کارِ پرت‌کننده بقیه را متوقف می‌کرد)؛ بدون سقف؛ interval بدون اعتبارسنجی.
- تصحیح: try/catch \Throwable هر task + lastFailures()؛ `maxTasks` (پیش‌فرض ۱۰۰۰)؛ `interval < 1` رد؛ reentrancy guard (snapshot پیش از تکرار).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-070 — OutboxEngine (src/Engines/outbox/)
- نوع: [x] مغایر
- یافتهٔ کد: docblock «تراکنشی/پایدار» نادرست (بافر درون‌حافظه‌ای)؛ بدون relay/idempotencyKey/gc/سقف.
- تصحیح: docblock صادقانه (in-memory buffer، volatile)؛ `relay(callable)` تحویل+markSent (at-least-once)؛ `idempotencyKey` ردِ تکراری؛ `gc(float $olderThan)`؛ `maxRecords` (پیش‌فرض ۱۰۰۰۰) + eviction.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-071 — EventBusEngine (src/Engines/eventbus/)
- نوع: [x] مغایر
- یافتهٔ کد: بدون ایزولاسیون خطا؛ dispatched map نامحدود؛ بدون اعتبارسنجی type؛ بدون recursion guard؛ auto-seq با caller int تصادف می‌کرد.
- تصحیح: try/catch \Throwable هر شنونده + lastFailures()؛ dispatched LRU ring (سقف ۱۰۰k)؛ type خالی رد → EventBusEngineException؛ recursion guard (reentrant dispatch از همان type skip)؛ auto-seq با پیشوند `auto-`.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-072 — EventDispatcherEngine (src/Engines/eventdispatcher/)
- نوع: [x] مغایر
- یافتهٔ کد: factory شکسته (`new EventDispatcherEngine()` بدون args → TypeError)؛ docblock «پایدار» نادرست؛ seq محلیِ Dispatcher با Store تصادف می‌کرد؛ بدون Outbox wiring.
- تصحیح: factory bus+store+outbox می‌سازد+boot+تزریق؛ docblock صادقانه (in-memory append-only buffer)؛ id کانونیک از Store (seq محلی حذف)؛ atomicity: Store first → Outbox → Bus (resilient: شکستِ Bus رخداد را در Store/Outbox نگه می‌دارد)؛ `relay()` پمپِ Outbox→Bus با idempotencyِ Bus؛ type خالی رد.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-073 — EventStoreEngine (src/Engines/eventstore/)
- نوع: [x] مغایر
- یافتهٔ کد: docblock «پایدار» نادرست (بافر درون‌حافظه‌ای)؛ بدون version/schemaVersion/aggregateId/stream/replay؛ بدون اعتبارسنجی type.
- تصحیح: docblock صادقانه (in-memory append-only buffer، volatile)؛ `version` + `schemaVersion` در record؛ `aggregateId` + `stream()`؛ `replay(since, applier)`؛ type خالی رد → EventStoreEngineException.
- وضعیت: [x] بروزرسانی شد

### DOC-FOLLOWUP-005 — APCu از پشتهٔ بوتِ تست حذف شد (MEDIUM/LOW)
- نوع: [x] بروزرسانی شد
- یافته: `isHealthyCheck` صادقانهٔ APCu (`apcu_enabled()`) در محیطِ CLI بدون enable_cli نادرست است؛ باقی‌ماندنِ آن در `tavaanTestStack()` باعث می‌شد `Boot::isHealthy()` کل پشته را قرمز کند. APCu درایورِ non-vital و وابستهٔ backend است و در پشته به‌عنوان درایورِ کش استفاده نمی‌شد (فقط Memory+File در cacheDrivers).
- تصحیح: از StackFactory boot stack حذف شد؛ مستقیماً در آزمونِ عملکردیِ خود (با مدیریتِ نبودِ backend) آزمایش می‌شود.
- وضعیت: [x] بروزرسانی شد

### DOC-FOLLOWUP-006 — RedisCache isHealthy probe تنها پس از اتصال (LOW)
- نوع: [ ] در انتظار (محدودیتِ مستند)
- یافته: `isHealthyCheck` فقط در صورت اتصالِ ازپیش‌باز (lazy) ping می‌زند؛ تا پیش از اولین عملیات `true` برمی‌گرداند. آزمونِ «isHealthynfalse هنگام unreachable» بدون سرور یا mock متصلِ ناکام قابل اجرا نیست. کدِ probe موجود است (try/ping/catch) اما بدون سرورِ واقعی قابل اعتبارسنجی نیست.
- وضعیت: [ ] در انتظار (نیازمند Redis سرور یا mock تزریق‌شده برای آزمون کامل)

---

## گروه ۴ — ماندگاری (Persistence) — بازنویسی کامل + رفع ۸ HIGH

### DOC-ENG-014 — DatabaseEngine (src/Engines/database/)
- نوع: [x] مغایر
- یافتهٔ کد: تزریق شناسه خام (concat) در سراسر گروه؛ `mkdir(...,0777)`؛ `getMessage()` در پیام استثنا (نشت schema)؛ `lastInsertId()` int-cast اجباری؛ `isHealthyCheck` همیشه true (بدون ping)؛ `dependsOn engine.config` استفاده‌نشده.
- تصحیح: `Quoter` متمرکز + `quoteIdentifier()` (ریشهٔ رفع SQLi) با nameHash در صورت نامعتبر؛ `mkdir` با `0700` + umask؛ پیام ایمن (`database connection failed`) + خطای خام فقط در context (مسیر برای SQLite مجاز)؛ `createPdo()` برای استخر؛ `lastInsertId(): string` (PG string-PK حفظ)؛ `isHealthyCheck` با `SELECT 1` ping (وصل‌نشده = boot-مستقل true)؛ `use()` deprecated؛ `dependsOn` → `[]`.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-015 — QueryBuilderEngine (src/Engines/querybuilder/)
- نوع: [x] مغایر
- یافتهٔ کد: شناسه‌ها و اپراتور مستقیماً در SQL concat (تزریق تک‌دستوری HIGH)؛ بدون allowlist اپراتور؛ IN بدون بسط آرایه؛ نشت حالت بین ساخت‌ها؛ `dependsOn engine.database` در سازندهٔ خالص.
- تصحیح: هر شناسه از `Quoter::quote` (از طریق `QueryRenderer`)؛ `OPERATORS` allowlist + ردِ نامعتبر با opHash؛ IN/NOT IN بسط `(?, ?, ?)` + push پارامترها؛ `*` فقط در select؛ reset در پایان هر toXxx (نشتی نیست)؛ `QueryRenderer` جدا شده؛ `dependsOn` → `[]` (سازندهٔ خالص، Quoter استاتیک).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-016 — MigrationEngine (src/Engines/migration/)
- نوع: [x] مغایر
- یافتهٔ کد: بدون تراکنشِ هر مهاجرت؛ بدون rollback؛ `_migrations` بدون batch؛ `dependsOn engine.query-builder` استفاده‌نشده؛ نام مهاجرت اعتبارسنجی‌نشده؛ بدون sentinel تخریبی.
- تصحیح: هر مهاجرت در `TransactionEngine->run()` (DDL تراکنشی در SQLite) + بستهٔ اتمیک با تراکنش بیرونی (شکست یکی → کل بسته rollback)؛ `rollback(targetVersion)` بازگردانی LIFO با رجیستر down؛ ستون `batch`؛ اعتبارسنجی نام `^[a-zA-Z0-9_-]+$`؛ `destructive:true` نیازمند force؛ `dependsOn` → `[engine.database, engine.transaction]`.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-017 — TransactionEngine (src/Engines/transaction/)
- نوع: [x] مغایر
- یافتهٔ کد: تودرتوی جعلی (بدون SAVEPOINT)؛ سوراخ rollback هنگام شکست commit؛ commit/rollback در سطح ۰ پرتاب می‌کرد؛ `run()` بدون finally؛ بدون retry deadlock.
- تصحیح: SAVEPOINT واقعی (`tavaan_sp_<level>`)؛ commit/rollback idempotent در سطح ۰؛ commit شکست → rollBack اجباری پیش از rethrow؛ `run()` با retry deadlock روی SQLSTATE 40001/40P01 (max 3, backoff نمایی)؛ DatabaseConnection interface (تزریق mock برای تست commit-failure).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-018 — RepositoryEngine (src/Engines/repository/)
- نوع: [x] مغایر
- یافتهٔ کد: `dependsOn engine.query-builder` استفاده‌نشده؛ بدون قرارداد مخزن.
- تصحیح: `RepositoryContract<T>` interface + `for()` آن را برمی‌گرداند (OrmCore anonymous class با جراحی کمینه پیاده می‌کند)؛ `dependsOn` → `[engine.orm-core]` (qb حذف).
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-019 — ConnectionPoolEngine (src/Engines/connectionpool/)
- نوع: [x] مغایر
- یافتهٔ کد: PDO دستی می‌سازد (dependsOn engine.database تعریف‌شده ولی استفاده‌نشده)؛ بدون `withConnection` try/finally؛ بدون ریست حالت در release؛ بدون ping-on-acquire؛ بدون idle-eviction.
- تصحیح: تزریق `DatabaseConnection` + `createPdo()` (نه PDO دستی)؛ `withConnection` با finally؛ release → rollBack بازمانده + ریست ATTR؛ acquire → ping `SELECT 1` و دورریزی مرده؛ idle-eviction با idleTimeout؛ `dependsOn engine.database` اکنون صادقانه.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-020 — SeederEngine (src/Engines/seeder/)
- نوع: [x] مغایر
- یافتهٔ کد: بدون محافظ تولید؛ بدون idempotency؛ شناسه‌ها concat؛ خروجی int.
- تصحیح: محافظ تولید (`APP_ENV=production` بدون `--force` → استثنا)؛ حالت‌های `insert|upsert|truncate` (truncate نیازمند force)؛ شناسه‌ها از Quoter؛ خروجی ساخت‌یافته `['inserted','skipped','table']`.
- وضعیت: [x] بروزرسانی شد (دور ۲: رفع fail-open در کارخانه — `APP_ENV` تنظیم‌نشده اکنون 'production' فرض می‌شود تا `--force`؛ مستندسازی در docblock موتور).

### DOC-ENG-122 — SchemaBuilderEngine (src/Engines/schemabuilder/)
- نوع: [x] مغایر
- یافتهٔ کد: `$definition` رشتهٔ خام DDL (تزریق در DDL)؛ شناسه‌ها concat در drop/columns.
- تصحیح: `ColumnSpec` VO + `ColumnType` enum allowlist (INTEGER/TEXT/REAL/BLOB/NUMERIC/BOOLEAN/DATE/DATETIME/VARCHAR)؛ `renderColumn` فقط نشانه‌های allowlist؛ شناسه‌ها از Quoter؛ `alterTable(AlterAction)` برای add/drop/rename؛ پیش‌فرض با escape نوع‌محور.
- وضعیت: [x] بروزرسانی شد

### DOC-ENG-105 — OrmCoreEngine (src/Engines/ormcore/) — بازنویسی کامل (DOC-FOLLOWUP-012 resolved)
- نوع: [x] بازنویسی کامل (گروه ۵a)
- یافتهٔ کد: anonymous class درون `repository()`، بدون fillable/guarding، persist با concat (SQLi شناسه در دور ۲ گروه ۴ رفع شد اما معماری ضمنی بود).
- تصحیحِ این گروه: `EntityMetadata` VO + `registerMetadata`/`metadataOf`؛ `persist(EntityMetadata, row)` با `guardFillable` (رد mass-assignment با Hydration) + Quoter روی table/pk/ستون‌ها؛ `GenericRepository` واقعی (IdentityMap + clamp ≤1000 + `with()` eager-load)؛ `findFirst`/`findManyWhereIn`/`manyToMany` (همه Quoter-routed)؛ `lastInsertId(): string`؛ dependsOn `[engine.database]` (query-builder حذف شد).
- وضعیت: [x] بازنویسی شد (گروه ۵a — DOC-FOLLOWUP-012 resolved)

### DOC-ENG-106 — HydratorEngine (src/Engines/hydrator/) — بازنویسی کامل (گروه ۵a)
- نوع: [x] بازنویسی کامل
- یافته: `hydrate`/`extract` استاتیک، `(array)$entity` → نشت خصوصی‌ها، بدون اعتبارسنجی نوع، بدون حد عمق.
- تصحیح: `hydrate(row, EntityMetadata, map?, resolver?, depth)` نمونه با ReflectionClass + `guardFillable`/`projectFillable` + اجبار نوع (coercion '42'→42) + رد readonly + حد عمق MAX_DEPTH=5 (چرخه)؛ `extract(entity, meta?)` فقط fillable یا فقط عمومی (رفع نشت). dependsOn `[]` (تبدیل خالص).
- وضعیت: [x] بازنویسی شد

### DOC-ENG-107 — IdentityMapEngine (src/Engines/identitymap/) — بازنویسی کامل (گروه ۵a)
- نوع: [x] بازنویسی کامل
- یافته: بدون سقف حافظه (رشد نامحدود)؛ وابستگی استفاده‌نشده به orm-core.
- تصحیح: `CAP=10000` + حلقهٔ LRU (اخراج قدیمی‌ترین هنگام عبور از سقف)؛ `evict`/`invalidate`/`has`؛ حفظ تضاد نمونه (set روی کلید متفاوت → IdentityMap exception). dependsOn `[]`.
- وضعیت: [x] بازنویسی شد

### DOC-ENG-108 — UnitOfWorkEngine (src/Engines/unitofwork/) — بازنویسی کامل + رفع ۲ CRITICAL (گروه ۵a)
- نوع: [x] بازنویسی کامل + CRITICAL
- یافته: SQLi regression (concat در ۳ سایت درج/ویرایش/حذف — Quoter استفاده‌نشده)؛ بدون mass-assignment guard؛ بافرها داخل closure پاک می‌شدند (شکست → clear هرگز اجرا نمی‌شد).
- تصحیح: SQLi — واگذاری کامل SQL به `QueryBuilderEngine::toInsert/toUpdate/toDelete` (ساختاری غیرقابل‌معرفی‌مجدداً)؛ تنها استثنا optimistic-lock با `version = version + 1` (هر دو طرف Quoter-routed)؛ mass-assignment — `registerNew`/`registerDirty` متادیتا + `guardFillable`؛ rollback consistency — evictionها در آرایهٔ محلی + `try/finally` (موفق → اعمال + clear؛ شکست → حفظ بافر + نقشه دست‌نخورده)؛ `clear()`؛ optimistic locking (`?int $expectedVersion` → rowCount=0 → UnitOfWorkEngineException). dependsOn `[engine.transaction, engine.identity-map, engine.query-builder]`.
- وضعیت: [x] بازنویسی شد (۲ CRITICAL رفع شد)

### DOC-ENG-109 — RelationshipManagerEngine (src/Engines/relationshipmanager/) — بازنویشی (گروه ۵a)
- نوع: [x] بازنویشی
- یافته: N+1 (hasMany والد→فرزند)؛ hasOne ۱۰۰۰ ردیف می‌آورد تا ۱ برگرداند؛ بدون belongsTo/manyToMany.
- تصحیح: `findFirst` (LIMIT 1) برای hasOne؛ `loadForMany` (یک پرس‌وجوی IN برای N والد — رفع N+1) سطل‌بندی‌شده بر parentId؛ `belongsTo`؛ `manyToMany` (JOIN با Quoter از طریق OrmCore)؛ limit قابل‌پیکربندی. dependsOn `[engine.orm-core]` (حفظ).
- وضعیت: [x] بازنویشی شد

### DOC-ENG-110 — LazyProxyEngine (src/Engines/lazyproxy/) — بازنویشی (گروه ۵a)
- نوع: [x] بازنویشی
- یافته: کلاس ناشناس با fallback `\stdClass` هنگام هدف null (silent)؛ بدون __debugInfo (نشت Closure عبر var_dump)؛ بدون محافظ بازگشت (segfault)؛ بدون __set/__isset/__toString/dispose.
- تصحیح: کلاس مستخرج `LazyProxy` با `__debugInfo` (فقط loaded+targetClass — بدون نشت)؛ شمارندهٔ عمق MAX_DEPTH=16 (loader بازگشتی/خود-برگشت → Hydration نه segfault)؛ هدف null → Hydration صریح (حذف stdClass)؛ `__set` → Hydration (فقط‌خواندنی)؛ `__isset`/`__toString`/`dispose()`. dependsOn `[]` (پوشش Closure خالص).
- وضعیت: [x] بازنویشی شد

### DOC-ENG-116 — EntityFactoryEngine (src/Engines/entityfactory/) — بازنویشی (گروه ۵a)
- نوع: [x] بازنویشی
- یافته: `create(className, overrides, defaults)` بدون fillable guard؛ `new $className()` روی موجودیت با سازندهٔ اجباری → Error خام.
- تصحیح: `create(EntityMetadata, overrides, defaults)` با `guardFillable` (رد mass-assignment) + واگذاری به `HydratorEngine::hydrate` (newInstanceWithoutConstructor → بدون Error خام؛ نقطهٔ یکتای اعتبارسنجی نوع). dependsOn `[engine.hydrator]` (was orm-core — استفاده‌نشده).
- وضعیت: [x] بازنویشی شد

### DOC-ENG-98 — ValueObjectEngine (src/Engines/valueobject/) — بازنویشی (گروه ۵a)
- نوع: [x] بازنویشی
- یافته: `hash` وابسته به ترتیب کلیدها (json_encode بدون ksort)؛ شکست json_encode → هش خالی بی‌صدا؛ isHealthyCheck همیشه true.
- تصحیح: `ksort` بازگشتی پیش از json_encode (رفع وابستگی به ترتیب)؛ try/catch → ValueObjectEngineException هنگام شکست encode؛ `freezeClass(voClass, args)` (اعتبارسنجی در سازندهٔ VO)؛ `equalsFrozen(a, b)` (هش استخراج via valueOf/public props)؛ `isHealthyCheck` واقعی (تأیید هش ۶۴hex). dependsOn `[]` (حفظ).
- وضعیت: [x] بازنویشی شد

### DOC-ENG-111 — SoftDeleteEngine (src/Engines/softdelete/) — بازنویسی کامل + رفع CRITICAL (گروه ۵b)
- نوع: [x] بازنویسی کامل
- یافته: CRITICAL — `activeScope()` رشتهٔ خام `'"deleted_at" IS NULL'` برمی‌گرداند و scope کاملاً OPT-IN است (فراخوان باید دستی AND کند)؛ هر مسیر queryی که فراموش کند ردیف‌های حذف‌شده را نشت می‌دهد. Clock hardcoded `date('c')` (نه UTC، نه قابل‌کنترل). تعارض undelete روی ردیف فعال بررسی نمی‌شود. dependsOn `[engine.orm-core]` دروغ (orm-core استفاده نمی‌شد).
- تصحیح: `SoftDeleteScope` VO (پیاده‌سازی ScopeInterface، شناسه از Quoter::quote نه رشتهٔ خام) در boot با `OrmCore::registerScope()` ثبت می‌شود → find/findFirst/findBy/findManyWhereIn به‌صورت خودکار ردیف‌های حذف‌شده را مستثنی می‌کنند (نشست در منبع، نه opt-in). تزریق ClockEngine؛ `markDeleted`/`restore` هر دو pure (spread). `forceDelete` (DELETE سخت، scope-bypass) + `restorePersisted` (با چک تعارض از طریق `findIgnoringScopes` → SoftDeleteEngineException). `schemaHint` ColumnSpec nullable DATETIME. `activeScope`/`activeOnly` helper دفاع در عمق نگه داشته شد. dependsOn `[engine.clock, engine.orm-core]` (هر دو استفاده می‌شوند).
- وضعیت: [x] بازنویسی شد + CRITICAL رفع شد

### DOC-ENG-112 — TimestampableEngine (src/Engines/timestampable/) — بازنویسی (گروه ۵b)
- نوع: [x] بازنویسی
- یافته: Clock hardcoded `date('c')` (نه قابل‌کنترل برای تست)؛ timezone محلی (نه UTC)؛ `stampUpdating` درجایي mutation می‌کند (نه pure).
- تصحیح: تزریق ClockEngine؛ هر دو متد از `nowUtc()->format('c')` (ISO-8601 + UTC، منبع یکتای UTC). `stampUpdating` pure (spread، ورودی دست‌نخورده) — هم‌قرارداد با stampCreating. `stampCreating` created_at موجود را حفظ می‌کند. dependsOn `[engine.clock]` (was `[engine.orm-core]` — orm-core استفاده نمی‌شد).
- وضعیت: [x] بازنویسی شد

### DOC-ENG-113 — CollectionEngine (src/Engines/collection/) — بازنویسی (گروه ۵b)
- نوع: [x] بازنویسی
- یافته: فقط IteratorAggregate + Countable؛ ArrayAccess/JsonSerializable ناقص (`[]`/`isset`/`json_encode` رفتار ناقص)؛ `toArray` مرجع داخلی برمی‌گرداند (قابل تغییر از بیرون)؛ map اندیس‌ها را بازنمونه نمی‌کند.
- تصحیح: پیاده‌سازی کامل \IteratorAggregate + \Countable + \ArrayAccess + \JsonSerializable. offsetSet/offsetUnset → Hydration (تغییرناپذیر). toArray کپی برمی‌گرداند. map/filter با array_values (اندیس‌های متوالی). سازنده array_values (نرمال‌سازی به فهرست). getIterator snapshot. dependsOn `[]` (حفظ).
- وضعیت: [x] بازنویسی شد

### DOC-ENG-114 — PaginationEngine (src/Engines/pagination/) — بازنویسی + رفع DoS (گروه ۵b)
- نوع: [x] بازنویسی
- یافته: HIGH DoS — بدون سقف perPage (می‌تواند کل جدول را بازگرداند: perPage=1_000_000)؛ `paginateQuery` برای مسیر DB وجود ندارد. dependsOn `[engine.query-builder]` دروغ.
- تصحیح: `MAX_PER_PAGE=100` clamp در paginate/limitOffset/paginateQuery. `paginateQuery(QueryBuilder, Database, table, page, perPage, where)` — SELECT با LIMIT/OFFSET نوع‌دار از QueryBuilder + COUNT(*) با Quoter (mirrors OrmCore::buildSelect)؛ شمای ۷-کلیدی `{items, page, perPage, total, pages, from, to}`. dependsOn `[engine.query-builder, engine.database]` (هر دو توسط paginateQuery استفاده می‌شوند).
- وضعیت: [x] بازنویسی شد + DoS رفع شد

### DOC-ENG-115 — DtoEngine (src/Engines/dto/) — بازنویسی + رفع CRITICAL (گروه ۵b)
- نوع: [x] بازنویسی کامل
- یافته: CRITICAL — `toArray()` همهٔ فیلدها را برهنه نشت می‌دهد (password/token)؛ بدون guardFillable (کلید خارج از fillable بی‌صدا پذیرفته می‌شود)؛ jsonSerialize پیاده‌سازی نشده.
- تصحیح: `DtoSchema` VO (fillable + hidden، اعتبارسنجی شناسه‌ها از Quoter::isValid در زمان ساخت — mirrors EntityMetadata). `make(data, DtoSchema)` کلید خارج از fillable → Hydration (mass-assignment guard). `toArray`/`jsonSerialize` فیلدهای hidden را با `array_diff_key($data, array_flip($hidden))` حذف می‌کنند. `withHidden` escape hatch برای فراخوان‌های مورد اعتماد. `__get` همچنان به hidden دسترسی می‌دهد (hidden = excluded از toArray/json ONLY، نه از __get). dependsOn `[]` (حفظ).
- وضعیت: [x] بازنویسی شد + CRITICAL رفع شد

### DOC-ENG-097 — DomainEventEngine (src/Engines/domainevent/) — بازنویسی + رفع CRITICAL + DOC-FOLLOWUP-010 (گروه ۵b)
- نوع: [x] بازنویسی کامل
- یافته: CRITICAL — payload خام برهنه نشت می‌کند (UserPasswordChanged هش را لو می‌دهد)؛ بدون hook به EventStore (DOC-FOLLOWUP-010)؛ شمای legacy `{id, type, payload, at}` با EventStore هم‌راستا نیست.
- تصحیح: `DomainEventSinkInterface` + `PayloadRedactorInterface` (src/Domain/) + `EventStoreSink` آداپتور (روی EventStoreEngine) + `SensitiveFieldRedactor` (password/token/secret/hash/api_key/pin → '[redacted]'). `record(type, payload, aggregateId, schemaVersion, version)` payload را ابتدا redact می‌کند سپس به سینک می‌سپارد؛ رخداد کامل با شمای EventStore `{id, seq, type, payload, aggregateId, version, schemaVersion, recordedAt}` برمی‌گرداند (نه کلید legacy `at`). standalone-safe (sink/redactor nullable → ساخت محلی با همان شمای). `all`/`since`/`count` روی لیست محلی؛ `all` کپی سطحی (تغییرناپذیر). dependsOn `[]` (sink تزریق‌شده/قابل‌تعویض — الگوی Hydrator/IdentityMap تنبل OrmCore).
- وضعیت: [x] بازنویسی شد + CRITICAL رفع شد + DOC-FOLLOWUP-010 hook resolved
- engine.database: `[engine.config]` → `[]` (استفاده‌نشده بود).
- engine.query-builder: `[engine.database]` → `[]` (سازندهٔ خالص، Quoter استاتیک).
- engine.migration: `[engine.database, engine.query-builder]` → `[engine.database, engine.transaction]` (qb استفاده‌نشده، transaction اکنون تزریق می‌شود).
- engine.repository: `[engine.query-builder, engine.orm-core]` → `[engine.orm-core]` (qb استفاده‌نشده).
- engine.connection-pool: `[engine.database]` حفظ — اکنون صادقانه (قبلاً تعریف‌شده ولی PDO دستی؛ اکنون `createPdo` از DatabaseEngine).
- engine.transaction/engine.seeder/engine.schema-builder: بدون تغییر `[engine.database]`.

### DOC-FOLLOWUP-010 — بازسیمی eventstore/outbox/queue روی engine.database (MEDIUM)
- نوع: [ ] در انتظار (rewiring پایدار) · [x] partially resolved (hook قرارداد)
- یافته: بستر ماندگاری (engine.database + Quoter + Transaction SAVEPOINT + ConnectionPool) اکنون آماده است؛ موتورهای رویداد (گروه ۳: EventStore/Outbox/Queue) درون‌حافظه‌ای‌اند و هنوز روی engine.database سیم‌کشی نشده‌اند.
- تصحیح: بازسیمیِ EventStore/Outbox به جدول‌های پایدار (با Quoter + Transaction) و Queue به استخر/جدول کار — معوق به گروه/فاز بعدی.
- ** partially resolved (گروه ۵b)**: قرارداد `DomainEventSinkInterface` (src/Domain/) + آداپتور `EventStoreSink` (روی EventStoreEngine درون‌حافظه‌ای) + `PayloadRedactorInterface`/`SensitiveFieldRedactor` افزوده شد. DomainEventEngine اکنون رخدادها را پس از redaction به سینک سپرده می‌کند و شمای کامل EventStore را برمی‌گرداند. EventStore درون‌حافظه‌ای امروز سینک زنده است؛ وقتی گروه ۳ EventStore را روی engine.database بازسیم‌کشی کند، خود EventStoreEngine مستقیماً DomainEventSinkInterface را پیاده می‌کند و آداپتور حذف می‌شود (LOW follow-up).
- وضعیت: [x] hook قرارداد resolved (گروه ۵b) · [ ] rewiring پایدار معوق به گروه ۳

### DOC-FOLLOWUP-011 — OrmCore تزریق شناسهٔ انتقالی (HIGH — گروه ۵)
- نوع: [x] رفع‌شده (دور ۲ گروه ۴)
- یافته: OrmCoreEngine (`persist`/`find`/`findBy`/`delete`/`repository`) همچنان شناسه‌ها را با concat خام در SQL می‌نویسد (`'"' . $table . '"'` و `'"' . $column . '"'`). PDO prepare از تزریق چنددستوری جلوگیری می‌کند اما تزریق تک‌دستوری شناسه/اپراتور همچنان HIGH است. در محیط تست (شناسه‌های معتبر) سبز است.
- تصحیح: هنگام بازنویسی کامل OrmCore در گروه ۵، همهٔ شناسه‌ها از `Quoter::quote` عبور کنند.
- وضعیت: [x] رفع‌شده — دور ۲ گروه ۴: هر `$table`/`$column`/کلید `array_keys($row|$sets)` در هر ۶ سایت SQL (`persist` UPDATE+INSERT، `find`، `findBy` table+column، `delete`) از `Quoter::quote` عبور می‌کند؛ مقادیر همچنان bound با `?`؛ پیام استثنای `tableOf` به hash-only. تست‌های ردِ SQLi در `PersistenceSqlSafetyTest.php` افزوده شد (ردِ جدول مخرب در find/persist/findBy/delete + تزریق کلید ستون در persist INSERT+UPDATE + تزریق ستون در findBy + رگرسیون مسیر خوش). گنجایش مهاجم `RepositoryEngine::for() → OrmCore` اکنون بسته است. بازنویسی کامل OrmCore (RepositoryContract generics، fillable، hydration) همچنان گروه ۵ → DOC-FOLLOWUP-012.

### DOC-FOLLOWUP-012 — بازنویسی کامل OrmCore (RepositoryContract generics، fillable، hydration) (MEDIUM — گروه ۵a)
- نوع: [x] رفع‌شده (گروه ۵a)
- یافته: OrmCoreEngine یک جراحی کمینهٔ compat بود: anonymous class درون `repository()`، `RepositoryContract` بدون generics، بدون فیلتر fillable/ guarding، هیدراتاسیون به `HydratorEngine` واگذار اما بدون نگاشت ستون/مستترسازی فیلدها. SQLi شناسه در دور ۲ رفع شد (DOC-FOLLOWUP-011) اما معماری کلی همچنان ضمنی بود.
- تصحیح: بازنویسی کامل در گروه ۵a اجرا شد — `EntityMetadata` VO (مالک fillable/guarded/primaryKey/relationships + اعتبارسنجی شناسه‌ها از Quoter در زمان ساخت)، `persist(EntityMetadata, row)` با فیلتر `guardFillable` (رد mass-assignment با Hydration)، `GenericRepository` واقعی (IdentityMap + clamp limit ≤ MAX_LIMIT=1000 + eager-load `with()`)، `RepositoryContract` با `with()`، `Hydrator` با ReflectionClass + اعتبارسنجی نوع + `extract` بدون نشت خصوصی + حد عمق تو‌در‌تو، `EntityFactory` واگذار به Hydrator، `UnitOfWork` با واگذاری SQL به QueryBuilder (رفع SQLi ساختاری) + rollback consistency + optimistic locking، `IdentityMap` با CAP/LRU، `LazyProxy` مستخرج با __debugInfo بدون نشت + حد بازگشت، `RelationshipManager` با `loadForMany` (رفع N+1) + `findFirst` (LIMIT 1)، `ValueObject` با ksort بازگشتی + freezeClass + equalsFrozen. مانیفست و قرارداد عمومی حفظ شد.
- وضعیت: [x] رفع‌شده (گروه ۵a — ۵۷۳/۵۷۳ سبز، 117 okUnits، static=0، critical grep صفر)

### DOC-FOLLOWUP-013 — گروه ۵b: ۶ موتور برگ ORM (Dto, Collection, Pagination, SoftDelete, Timestampable, DomainEvent) (HIGH — گروه ۵b)
- نوع: [x] رفع‌شده (گروه ۵b)
- زمینه: گروه ۵a (۸ موتور هستهٔ ORM: OrmCore/Hydrator/EntityFactory/IdentityMap/UnitOfWork/LazyProxy/RelationshipManager/ValueObject) در این دور بازنویسی شد. ۶ موتور برگ ۵b معوق ماندند؛ یافته‌های HIGH هر یک:
  - **Dto (۱۱۵)**: `toArray()` نشت پراپرتی‌های خصوصی (مانند `(array)$entity` در Hydrator قدیم)؛ پیاده‌سازی `jsonSerialize()` یا تکرار منطق هیدراتاسیون یا فقدان آن. تصحیح: `toArray` فقط فیلدهای declared/public از طریق Reflection + `jsonSerialize` هم‌راستا با `toArray`.
  - **Collection (۱۱۳)**: عدم پیاده‌سازی `ArrayAccess`/`JsonSerializable` کامل (رفتار ناقص `[]`/`isset`/`json_encode`). تصحیح: پیاده‌سازی کامل `ArrayAccess` + `JsonSerializable` + حافظ bounds.
  - **Pagination (۱۱۴)**: بدون سقف `perPage` (می‌تواند کل جدول را بازگرداند)؛ `paginateQuery` برای builder缺失. تصحیح: `perPage` clamp (≤MAX) + `paginateQuery(QueryBuilder, page, perPage)` با OFFSET/LIMIT نوع‌دار.
  - **SoftDelete (۱۱۱)**: بدون auto-scope (هر `find` ردیف‌های حذف‌شده را برمی‌گرداند)؛ بدون Clock (تاریخ hardcoded `date('c')`)؛ تعارض `undelete` روی ردیف حذف‌نشده. تصحیح: auto-scope `WHERE deleted_at IS NULL` + تزریق Clock + undelete idempotent.
  - **Timestampable (۱۱۲)**: بدون Clock (hardcoded)؛ بدون UTC (timezone محلی). تصحیح: تزریق Clock + UTC (+`Z`/ISO-8601).
  - **DomainEvent (۹۷)**: بدون hook به EventStore (DOC-FOLLOWUP-010)؛ عدم هم‌راستایی schema با EventStore؛ عدم redaction载荷. تصحیح: hook به EventStore (پس از rewiring DOC-FOLLOWUP-010) + schema هم‌راستا + redaction فیلدهای حساس.
- تصحیح: بازنویسی این ۶ موتور در گروه ۵b با همان قواعد گروه ۵a (EntityMetadata/fillable در صورت applicable، Quoter برای SQL، تست‌های رفتاری/امنیتی واقعی جایگزین stubها، dependsOn code↔disk sync).
- **وضعیت: [x] رفع‌شده (گروه ۵b)** — هر ۶ موتور بازنویسی شدند + ۲ CRITICAL امنیتی رفع شد (SoftDelete auto-scope leak via OrmCore ScopeInterface hook، Dto toArray leak + DomainEvent payload redaction). ۷ فایل جدید: `src/Domain/DomainEventSinkInterface.php`، `PayloadRedactorInterface.php`، `EventStoreSink.php`، `SensitiveFieldRedactor.php`، `DtoSchema.php` + `src/Orm/ScopeInterface.php` + `src/Engines/softdelete/src/SoftDeleteScope.php`. ۲ cross-batch additive touch: OrmCore scope-hook (registerScope + buildSelect/find/findManyWhereIn + findIgnoringScopes، ~۲۰ خط، بدون تغییر امضا/رفتار برای table‌های بدون scope) و ClockEngine::nowUtc() (۱ خط). ۶ تست stub با تست‌های رفتاری/امنیتی واقعی جایگزین شد (۴۱ تست جدید: auto-scope leak prevention، payload redaction، perPage cap، Clock freeze/UTC، hidden-field exclusion، ArrayAccess immutability، schema هم‌راستایی). ۳ dependsOn اصلاح: Pagination `[query-builder]`→`[query-builder, database]`، SoftDelete `[orm-core]`→`[clock, orm-core]`، Timestampable `[orm-core]`→`[clock]` (code↔disk JSON هم‌سنگ). تست: ۶۱۷/۶۱۷ سبز (۵۷۶ پایه + ۴۱ جدید)، gate ۱۱۷ okUnit/۰ نقص. گروه ۵ کامل (هر ۱۴ موتور).
- **residual LOW follow-up**: (۱) EventStore مستقیماً `implements DomainEventSinkInterface` (حذف آداپتور EventStoreSink) وقتی گروه ۳ روی engine.database بازسیم‌کشی کند؛ (۲) ColumnSpec `index: bool` (گروه ۴ LOW) برای راهنمای شمای ایندکس SoftDelete.

---

## گروه ۶a — Crypto/Identity (۵ موتور امنیتی: Hashing/Encryption/Secret/Password/Captcha)

### DOC-ENG-021 — EncryptionEngine (src/Engines/encryption/) — بازنویسی کامل (گروه ۶a)
- نوع: [x] بازنویسی کامل + رفع HIGH
- یافتهٔ کد: کلید از `hash('sha256', hex2bin($hex), true)` مشتق می‌شد (نه HKDF، بدون کانتکست‌بندی)؛ آستانهٔ رمزگشایی `< ۲۹` بود (متن‌خالی دقیقاً ۲۸ بایت = iv(۱۲)+tag(۱۶)، بازگشت اشتباه رد می‌شد)؛ بدون AAD (متن‌رمز به کانتکست کاربر/رکورد بسته نبود → بازپخش متقاطع)؛ بدون keyId برای لاگِ چرخش کلید؛ isHealthy همیشه true (غیرمعنا‌دار).
- تصحیح: تزریق `HashingEngine` در سازنده + `useKeyHex` از `hkdf(hex2bin($hex), 0, 'tavaan-encryption/v1')` (OWASP KDF، کانتکست‌بند)؛ آستانه `< ۲۸` + MIN_PAYLOAD_LEN=28 const؛ `encrypt($plain, $aad='')`/`decrypt($payload, $aad='')` با AAD به‌عنوان آرگومان هفتم openssl؛ `keyId()` = ۸ هگز اول sha256(key) (غیرمحرمانه، قطعی)؛ `isHealthyCheck()` = `key !== ''`. IV تصادفی ۱۲ بایتی و tag ۱۶ بایتی حفظ شد. Factory + init برای تزریق HashingEngine به‌روز شدند. `dependsOn`: `[]` → `["engine.hashing"]` (code↔disk هم‌سنگ).
- وضعیت: [x] رفع‌شده (گروه ۶a)

### DOC-ENG-022 — HashingEngine (src/Engines/hashing/) — افزایش + docblock (گروه ۶a)
- نوع: [x] افزایش جزئی + MEDIUM
- یافتهٔ کد: مالک یکتای KDF/MAC نبود (Encryption خود `hash()` می‌زد)؛ بدون متد `hkdf()` عمومی؛ بدون هشدار جدا کردن Password از Hashing.
- تصحیح: افزودن `hkdf(string $ikm, int $length = 32, string $info = ''): string` = `hash_hkdf('sha256', ...)` (RFC 5869، مالک یکتای KDF، اصل SRP)؛ docblock صریح: «برای رمزهای عبور از PasswordEngine استفاده کنید — NOT this engine». `sha256`/`hmac`/`safeCompare` (hash_equals) حفظ شد. `dependsOn`: `[]` (unchanged).
- وضعیت: [x] رفع‌شده (گروه ۶a)

### DOC-ENG-023 — PasswordEngine (src/Engines/password/) — بازنویسی کامل (گروه ۶a)
- نوع: [x] بازنویسی کامل + رفع HIGH + phantom dep
- یافتهٔ کد: `PASSWORD_BCRYPT` (بدون Argon2id، بدون پارامتر صریح)؛ `isStrong` فقط ۸ نویسه + ۲ کلاس (ضعیف)؛ `needsRehash` به BCRYPT (نه Argon2id) → مهاجرت قدیمی شکسته؛ phantom dep `engine.hashing` (Password هرگز از Hashing استفاده نمی‌کرد).
- تصحیح: Argon2id با `Argon2Params` VO جدید (`final readonly` با پیش‌فرض‌های OWASP: memoryCost=65536، timeCost=4، threads=1 + `toArray()`)؛ سازنده `?Argon2Params = null` (default `new Argon2Params()`)؛ `hash($plain)` با `PASSWORD_ARGON2ID` + رد رمز خالی (Security\Password)؛ `verify` الگوریتم‌آگنوستیک (Argon2id + BCRYPT قدیمی)؛ `needsRehash` به Argon2id (هش BCRYPT قدیمی → true = مهاجرت شفاف)؛ `isStrong` ≥۱۰ نویسه + ≥۳ از ۴ کلاس {کوچک، بزرگ، رقم، نماد} + هوک breach-list مستند. سقف ۷۲ بایت BCRYPT حذف شد (Argon2id سقف ندارد). `dependsOn`: `["engine.hashing"]` → `[]` (phantom حذف، code↔disk هم‌سنگ). Factory + init برای Argon2Params به‌روز شدند.
- وضعیت: [x] رفع‌شده (گروه ۶a)

### DOC-ENG-028 — CaptchaEngine (src/Engines/captcha/) — بازنویسی کامل + ۲ CRITICAL (گروه ۶a)
- نوع: [x] بازنویسی کامل + رفع ۲ CRITICAL + HIGH
- یافتهٔ کد (CRITICAL #1): `CaptchaEngineFactory::create()` و `init.php` با `new CaptchaEngine()` صفرآرگومان می‌ساختند در حالی که سازنده `HashingEngine` الزامی بود → `ArgumentCountError` هنگام ساخت؛ موتور از طریق کارخانهٔ خودش غیرقابل‌استفاده بود. تست manifest-stub با try/catch→class_exists این را پوشاند.
- یافتهٔ کد (CRITICAL #2): کلید HMAC هاردکد `'tavaan-captcha'` بود → توکن = تابع خالص پاسخ (a,b∈[2,9] → ۱۵ جمع ممکن) → مهاجم با ~۱۵ جفت (پرسش، توکن) جدول کامل پاسخ→توکن می‌سازد و کپچا را برای همیشه دور می‌زند. بدون nonce، بدون سرّ سرور، بدون انقضا، بدون single-use.
- تصحیح: سازنده `__construct(HashingEngine, ClockEngine, string $serverSecret, int $ttl=300, int $maxOperand=9)` (۵ پارامتر)؛ کلید سرور خالی → Security\Captcha هنگام ساخت (بدون fallback به literal). VO جدید `CaptchaChallenge` (`final readonly` {question, token, nonce, expiresAt}). توکن = `base64(nonce(16) . expiry(4B big-endian pack('N')) . HMAC-SHA256(answer . ':' . nonce . ':' . expiryBytes, serverSecret, true))`؛ `generate(): CaptchaChallenge`؛ `verify($token, $answer): void` تجزیه + رد انقضا (`clock->nowUtc()->getTimestamp() > expiry`) + `hash_equals` ثابت‌زمانی. `consume(string $nonce): void` = no-op hook برای ۶b Session (مستند: ۶a بازپخشِ درونِ پنجرهٔ انقضا را می‌پذیرد؛ ۶b با consume() single-use واقعی پیاده می‌کند). Factory + init برای تزریق HashingEngine + ClockEngine + کلید سرور (از env `TAVAAN_CAPTCHA_SECRET` در standalone، از `Secret::required('captcha.secret')` در ظرف) به‌روز شدند. `dependsOn`: `["engine.request"]` → `["engine.hashing","engine.clock"]` (code↔disk هم‌سنگ).
- وضعیت: [x] رفع‌شده (گروه ۶a)

### DOC-ENG-029 — SecretEngine (src/Engines/secret/) — افزایش + HIGH (گروه ۶a)
- نوع: [x] افزایش + رفع HIGH
- یافتهٔ کد: بدون متد `verify()` → caller مجبور به `===` خودی (حملهٔ زمان‌سنجی بالقوه)؛ بدون zeroization در shutdown؛ isHealthy همیشه true (غیرمعنا‌دار). قاب‌بندی اولیهٔ Coordinator «timing attack CRITICAL» اغراق‌آمیز بود: مقایسه‌های `!==` برای حضور کلید بود نه تطابق مقدار-به-مقدار؛ رفع واقعی = متد verify().
- تصحیح: افزودن `verify(string $key, string $provided): bool` = false اگر `!has($key)`، وگرنه `hash_equals(stored, provided)` (مستند: برای کلید وب‌هوک/مشترک؛ برای کلید API از `get()` استفاده کنید). `doShutdown()`: `sodium_memzero()` روی هر مقدار (best-effort، PHP COW) سپس `$this->secrets = []`. `isHealthyCheck()`: `count($this->secrets) > 0`. `dependsOn`: `[]` (unchanged — Environment آرگومان متد است).
- وضعیت: [x] رفع‌شده (گروه ۶a)

### DOC-FOLLOWUP-014 — گروه ۶a: ۵ موتور crypto/identity + ۲ CRITICAL + ۵ HIGH (گروه ۶a)
- نوع: [x] رفع‌شده (گروه ۶a)
- زمینه: ۵ موتور امنیتی هسته (Hashing/Encryption/Secret/Password/Captcha) بازنویسی شدند. ۲ CRITICAL در Captcha (factory TypeError + static HMAC key) + ۵ HIGH (Secret verify+zeroization، Encryption HKDF+empty-plaintext+AAD، Password Argon2id، Captcha nonce+expiry، phantom dependsOn).
- تصحیح: ۲ VO جدید (`CaptchaChallenge`، `Argon2Params`)؛ `Hashing::hkdf()` افزوده شد (مالک یکتای KDF)؛ ۵ فایل استثنای dead حذف شد (`captcha/secret/encryption/password/hashing` `exceptions/*EngineException.php` با کدهای 9483-9492 — scaffolding مرده، استثناهای مرکزی Security\* با کدهای 20001-20004 جایگزین). ۵ تست manifest-stub (try/catch→class_exists) با تست‌های رفتاری/امنیتی واقعی جایگزین شدند (۴۱ تست جدید: factory-TypeError، static-key-removal، nonce یکتایی، انقضای Clock، tamper ثابت‌زمانی، AAD، empty-plaintext، Argon2id params، needsRehash BCRYPT→Argon2id، hkdf قطعیت، RFC 4231 HMAC، RFC NIST sha256، zeroization، verify hash_equals). ۵ dependsOn اصلاح (code↔disk JSON هم‌سنگ): Encryption `[]`→`[hashing]`، Password `[hashing]`→`[]`، Captcha `[request]`→`[hashing,clock]` (Hashing/Secret unchanged). StackFactory و SecurityEnginesTest برای تزریق HashingEngine (Encryption) + ClockEngine + server secret (Captcha) + VO access به‌روز شدند. تست: ۶۵۰/۶۵۰ سبز (۶۲۰ پایه + ۳۰ جدید، ۲۳۴۴ سنجش)، gate ۱۱۷ okUnit/۰ نقص.
- **SecurityMonitor (موتور ۱۴مین امنیت) unmanifested است** — معوق به ۶b (deferred). این گروه ۵ موتور crypto/identity را پوشش می‌دهد؛ SecurityMonitor/Audit/Honeypot/Csrf/RateLimit/Session/Auth/Rbac در گروه‌های دیگر/قبلی پوشش داده شده‌اند.
- **Captcha single-use trade-off**: ۶a بازپخشِ درونِ پنجرهٔ انقضای ۵ دقیقه را می‌پذیرد (consume no-op)؛ ۶b Session با فراخوانی `consume($nonce)` و نگه‌داری مجموعهٔ nonce‌های مصرف‌شده single-use واقعی را پیاده می‌کند.
- وضعیت: [x] رفع‌شده (گروه ۶a — ۶۵۰/۶۵۰ سبز، 117 okUnits، critical grep صفر)

---

## گروه ۶b — Access/Session/Monitoring (۹ موتور: Session/FileSessionDriver/Csrf/RateLimit/Honeypot/Rbac/Auth/SecurityMonitor/AuditTrail) — گروه ۶ کامل

### DOC-FOLLOWUP-015 — گروه ۶b: ۹ موتور access/session/monitoring + ۴ HIGH access-control + متادیفکت کارخانه (گروه ۶b)
- نوع: [x] رفع‌شده (گروه ۶b)
- زمینه: ۹ موتور دسترسی/نشست/پایش بازنویسی شدند. ۴ HIGH access-control (Auth قفل‌حساب+برابرسازی زمان+bazتولید، Session کوکی+Cache، Rbac بازگشتی+چرخه+deny، AuditTrail پایدارسازی+redact) + متادیفکت: همهٔ ۹ کارخانه no-arg بودند (`new Engine()` صفرآرگومان با سازندهٔ چندآرگومان → ArgumentCountError؛ تست manifest-stub با try/catch→class_exists پوشاند). ۵ dependsOn phantom/معکوس اصلاح.
- تصحیح: ۹ فایل جدید (SessionConfig، SessionDriverContract، LockoutPolicy، RbacRole، AuditRecord، Redactor، CsrfConfig، HoneypotConfig، RateLimitConfig)؛ ۹ استثنای dead حذف شد؛ ۹ تست manifest-stub با تست‌های رفتاری/امنیتی واقعی جایگزین شدند (۶۶ تست جدید: timing-equalization، lockout+retryAfter، regenerate-on-login، logout-invalidates، needsRehash BCRYPT→Argon2id، cookie HttpOnly+SameSite، regenerate-deletes-old-Cache، destroy+expired-cookie، resume-second-request، consumeNonce single-use، recursive ۳-level، cycle terminates، deny-precedence، verifyChain+mutate، redaction، frozen-Clock deterministic hash، Logger forwarding، persisted-chain reload، at-rest encryption، tampered-load raises، flock no-corruption، AAD cross-session replay، gc، single-use TTL، rotate، field()، multi-signal isBot، bait UA، red+logger، clear→green، windowed decay، threshold-from-Config، sliding-window decay، clear). Captcha consume() hook در Session پیاده شد (closes ۶a limitation). SecurityMonitor manifest EXISTS (۶a miscount corrected). StackFactory و SecurityEnginesTest + ObservabilityEnginesTest برای تزریق Cache/Clock/Hashing/Encryption/RateLimit/LockoutPolicy/SessionConfig/Config/Logger/Audit/File/Redactor به‌روز شدند. تست: ۷۱۶/۷۱۶ سبز (۶۵۰ پایه + ۶۶ جدید، ۲۵۴۷ سنجش)، gate ۱۱۷ okUnit/۰ نقص.
- **انحراف مستند**: SecurityMonitorConfig VO ساخته نشد — به‌جای آن `ConfigEngine` مرکزی (آستانه/پنجره از `security.monitor.threshold`/`window_seconds`) + ClockEngine اختیاری تزریق شد، مطابق spec سازندهٔ `(Config, ?Cache, ?Logger, ?Clock)`. RateLimitEngine نیز `?ClockEngine` اختیاری گرفت (برای تست قطعی sliding-window). هر دو بدون تغییر dependsOn رسمی (Clock به‌عنوان aid تست‌زمان، نه dep سخت).
- **گروه ۶ کامل**: پس از ۶b، هر ۱۴ موتور امنیتی (۵ crypto/identity از ۶a + ۹ access/session/monitoring از ۶b) بازنویسی‌شده‌اند.
- وضعیت: [x] رفع‌شده (گروه ۶b — ۷۱۶/۷۱۶ سبز، 117 okUnits، critical grep صفر، گروه ۶ کامل)

### DOC-ENG-024 — AuthEngine (src/Engines/auth/) — بازنویسی کامل + HIGH access-control (گروه ۶b)
- نوع: [x] بازنویسی کامل + رفع HIGH (cross-group A)
- یافتهٔ کد: قفل‌حساب پس از verify (نه قبل — deny timing روی حساب قفل)؛ کاربر ناموجود بدون تأیید هش → enumeration oracle زمان‌سنجی؛ بدون بازتولید شناسه روی ورود (session fixation)؛ بدون مهاجرت needsRehash؛ کارخانه `new AuthEngine()` صفرآرگومان با ctor دوآرگومان.
- تصحیح: ctor `(PasswordEngine, SessionEngine, RateLimitEngine, LockoutPolicy)`؛ `attempt`: قفل‌حساب از RateLimit اول (`rateLimit->attempt('login:'.$user, maxAttempts, windowSeconds)` → `!allowed` ⇒ `Access\AccountLocked` با retryAfter، بدون کار رمز)؛ برابرسازی زمان با `dummyHash` Argon2id در LockoutPolicy (کاربر ناموجود ≈ کاربر واقعی، ±باند)؛ ناموفق → `InvalidCredentials` (بدون نشت)؛ موفق → `rateLimit->clear` + `session->regenerate` + set + `needsRehash`→rehash. `logout` regenerate+remove. `user/check/id`. VO `LockoutPolicy` (maxAttempts=5، windowSeconds=300، lockoutSeconds=900، dummyHash پیش‌محاسبه‌شده). `dependsOn`: `[password,session]`→`[password,session,rate-limit]`. Factory+init تزریق ۴ dep. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۶b)

### DOC-ENG-025 — RbacEngine (src/Engines/rbac/) — بازنویسی کامل + HIGH (گروه ۶b)
- نوع: [x] بازنویسی کامل + رفع HIGH (cross-group D)
- یافتهٔ کد: `roleCan` تنها یک‌سطح ارث‌بری (نه بازگشتی)؛ بدون تشخیص چرخه (A→B→A هنگ)؛ بدون deny-precedence؛ dependsOn معکوس (`engine.auth` — Auth از RBAC استفاده می‌کند، نه برعکس).
- تصحیح: `roleCan` بازگشتی با visited-set (cycle guard → terminates و false)؛ deny-precedence (`!perm` در لیست → false فوری، قبل از allow)؛ `defineRole` فرم آرایه‌ای قدیمی OR `RbacRole` VO (allows/denies/inherits جدا)؛ signature `string $user` decoupled. `dependsOn`: `[auth]`→`[]` (standalone). VO `RbacRole`. Factory+init بدون dep. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۶b)

### DOC-ENG-026 — CsrfEngine (src/Engines/csrf/) — افزایش + MEDIUM (گروه ۶b)
- نوع: [x] افزایش + رفع MEDIUM
- یافتهٔ کد: `validate` از `token()` می‌خواند که توکن تنبلی ضرب می‌کرد (side-effect — validate توکن می‌ساخت)؛ بدون TTL؛ بدون single-use؛ بدون field helper.
- تصحیح: ctor `(SessionEngine, ClockEngine, CsrfConfig)`؛ توکن به‌فرم `{token, issuedAt}` در نشست؛ `validate` توکن ذخیره‌شده را مستقیم می‌خواند (نه ضرب تنزل) → `Access\Csrf` اگر نباشد؛ بررسی TTL (`now - issuedAt > ttl`)؛ `singleUse` → چرخش پس از موفقیت؛ `field()`/`meta()`. VO `CsrfConfig` (singleUse=false، ttlSeconds=3600). `dependsOn`: `[session]`→`[session,clock]`. Factory+init تزریق Session+Clock. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۶b)

### DOC-ENG-027 — RateLimitEngine (src/Engines/ratelimit/) — افزایش + LOW (گروه ۶b)
- نوع: [x] افزایش + رفع LOW
- یافتهٔ کد: بدون `clear` (Auth نمی‌توانست پس از ورود موفق شمارنده را بازنشانی کند)؛ تنها پنجرهٔ ثابت؛ پیشوند کلید هاردکد.
- تصحیح: `clear(string $key)` → `cache->delete(prefix.key)`؛ استراتژی `sliding` (فهرست مهرهای زمانی + هرس بازگشتی + count=length) در کنار `fixed`؛ پیشوند قابل‌پیکربندی؛ `?ClockEngine` اختیاری برای تست قطعی؛ `isHealthyCheck`. VO `RateLimitConfig` (strategy=fixed، prefix='rl:'). `dependsOn`: `[cache]` (هم‌سنگ). Factory+init تزریق Cache. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۶b)

### DOC-ENG-031 — SessionEngine (src/Engines/session/) — بازنویسی کامل + HIGH (گروه ۶b)
- نوع: [x] بازنویسی کامل + رفع HIGH (cross-group B)
- یافتهٔ کد: بار نشست درون‌حافظه‌ای (نه Cache-backed با وجود dependsOn `[cache]`)؛ بدون پارامتر کوکی (HttpOnly/SameSite/Secure)؛ regenerate کلید قدیم را حذف نمی‌کرد؛ destroy کوکی منقضی پخش نمی‌کرد؛ بدون هوک consume.
- تصحیح: ctor `(CacheEngine, SessionConfig)`؛ بار در Cache با TTL=lifetime؛ `start` mint ID + persist + applyCookieIni؛ `regenerate` انتقال داده + حذف کلید Cache قدیم (session_regenerate_id(true))؛ `destroy` حذف کلید + کوکی منقضی؛ `set/get/has/remove` write-through؛ `resume(id)` برای درخواست دوم + strict mode؛ `cookieHeader()` (HttpOnly; SameSite=Lax; Secure از HTTPS)؛ `consumeNonce`/`isNonceConsumed` (single-use کپچا، TTL ۳۰۰ثانیه، cross-group C). VO `SessionConfig` (cookieName, lifetime, httpOnly, secure, sameSite, useStrictMode) + cookie helpers. `SessionDriverContract` استخراج شد. `dependsOn`: `[cache]` (هم‌سنگ). Factory+init تزریق Cache+SessionConfig. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۶b)

### DOC-ENG-032 — FileSessionDriverEngine (src/Engines/filesessiondriver/) — افزایش + MEDIUM (گروه ۶b)
- نوع: [x] افزایش + رفع MEDIUM
- یافتهٔ کد: بار به‌صورت JSON خوانا (نه رمزنگاری‌شده درجا)؛ بدون قفل (فساد رقابتی)؛ بدون GC؛ File اختیاری.
- تصحیح: ctor `(SessionEngine, FileEngine, ?EncryptionEngine)` (File الزامی)؛ at-rest encryption با AAD=sessionId (بازپخش متقاطع بسته)؛ قفل flock هر نشست (`sessions/.lock.<id>`، release در finally)؛ `gc(maxLifetime, probability)` هرس فایل‌های منقضی؛ پیاده‌ساز `SessionDriverContract`. `dependsOn`: `[session]`→`[session,file,encryption]`. Factory+init تزریق Session+File+Encryption. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۶b)

### DOC-ENG-036 — AuditTrailEngine (src/Engines/audittrail/) — بازنویسی کامل + HIGH (گروه ۶b)
- نوع: [x] بازنویسی کامل + رفع HIGH
- یافتهٔ کد: هش از `hash('sha256',...)` خام (نه HashingEngine — نقض SRP)؛ مهر زمان از `date('c')` (نه قطعی)؛ بدون پایدارسازی؛ بدون redaction؛ dependsOn phantom `[logger,audit]` (هیچ‌کدام تزریق نمی‌شدند)؛ کارخانه صفرآرگومان.
- تصحیح: ctor `(HashingEngine, ClockEngine, ?LoggerEngine, ?AuditEngine, ?FileEngine, ?Redactor)`؛ هش از `hashing->sha256`؛ مهر زمان از `clock->nowUtc()->format('c')`؛ پایدارسازی append-only (`audit/chain.jsonl` via File)؛ `verifyChain` از فایل می‌خواند اگر File تزریق‌شده + تشخیص شکاف seq؛ `Redactor` (`password/secret/token/authorization/cookie`→`[REDACTED]`، بازگشتی)؛ هدایت به Logger+Audit. VO `AuditRecord` + `Redactor`. `dependsOn`: `[logger,audit]`→`[hashing,clock,logger,audit]`. Factory+init تزریق Hashing+Clock+(اختیاری‌ها). استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۶b)

### DOC-ENG-037 — SecurityMonitorEngine (src/Engines/securitymonitor/) — بازنویسی کامل + MEDIUM (گروه ۶b)
- نوع: [x] بازنویسی کامل + رفع MEDIUM
- یافتهٔ کد: شمارنده‌های درون‌حافظه‌ای (نه Cache-backed با وجود dependsOn `[config]`)؛ بدون پنجرهٔ زمانی/decay؛ بدون هشدار Logger؛ بدون clear؛ آستانه هاردکد/`useThreshold` نه از Config؛ کارخانه صفرآرگومان.
- تصحیح: ctor `(Config, ?CacheEngine, ?LoggerEngine, ?ClockEngine)`؛ آستانه/پنجره از Config (`security.monitor.threshold`/`window_seconds`، per-event اختیاری)؛ شمارنده‌های پنجره‌ای با decay در Cache؛ گذار به red → `logger->error('security.red')` + هوک `onRed`؛ `clear(?event)` برای بازیابی؛ `?ClockEngine` برای تست قطعی. `dependsOn`: `[config]`→`[config,cache,logger]`. Factory+init تزریق Config. استثنای dead حذف. (manifest از قبل موجود — ۶a miscount corrected.)
- وضعیت: [x] رفع‌شده (گروه ۶b)

### DOC-ENG-121 — HoneypotEngine (src/Engines/honeypot/) — افزایش + MEDIUM (گروه ۶b)
- نوع: [x] افزایش + رفع MEDIUM
- یافتهٔ کد: تنها سیگنال فیلد تله (نه چندسیگنالی)؛ بدون field helper؛ بدون آستانهٔ زمان/UA bait؛ dependsOn phantom `[request]` (input-as-arg است، نه وابستگی).
- تصحیح: ctor `(HoneypotConfig)`؛ `isBot(input, ?formRenderedAt, ?userAgent)` ترکیب ۳ سیگنال (فیلد تله پر / ارسال سریع‌تر از آستانه / UA طعمه)؛ `field()` فیلد مخفی aria-hidden + tabindex -1 + autocomplete off؛ `guard` بات→PermissionDenied، غیربات→`{bot:false}`. VO `HoneypotConfig` (fieldName, timeThresholdSeconds=2.0, baitUserAgents). `dependsOn`: `[request]`→`[]`. Factory+init بدون dep. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۶b)

---

## گروه ۷a — HTTP Pipeline (۹ موتور نمایش/اعتبارسنجی: Request/Response/Router/Middleware/UrlGenerator/Validator/ErrorBag/FlashMessages/Asset)

### DOC-FOLLOWUP-7A — گروه ۷a: ۹ موتور HTTP + ۲ CRITICAL + ۲ factory broken + ۶ phantom dependsOn
- نوع: [x] بازنویسی کامل
- یافتهٔ کد: ۲ CRITICAL — Response بدون مهار تزریق هدر (CRLF) + JSON با fallback خاموش `'{}'`؛ FlashMessages درون‌حافظه‌ای (نه session-backed → پیام‌ها پس از بازهدایت از دست می‌رفت). ۲ factory broken امروز (UrlGenerator/Asset صفرآرگومان با ctor وابسته → TypeError، پنهان‌شده با تست stub). ~۷ phantom dependsOn. HTTP pipeline جزیره‌های جدا (Request→Middleware→Router→Response غیرمتصل).
- تصحیح: درخت استثنای مرکزی `Exception\Http\*` (HttpException base ۹۲۰۰ + ۸ برگه: HeaderInjection/InvalidStatus/NotFound/MethodNotAllowed/UnknownRoute/MissingRouteParams/UnknownRouteParam/OpenRedirect) ساخته شد. ۹ استثنای dead per-engine حذف شد. ۶ phantom dependsOn حذف: Router `[]` (was `[request]`)، Middleware `[]` (was `[request,response]`)، Validator `[]` (was `[error-bag]` — reversed-phase)، FlashMessages `[session]` (was `[session,view]` — view به ۷b منتقل). ۳ factory fixed: UrlGenerator `create(Router)`، Asset `create(File, AssetConfig)`، FlashMessages `create(Session)`. ۶ factory no-arg باقی (Request/Response/Router/Middleware/Validator/ErrorBag). code↔disk dependsOn هم‌سنگ برای هر ۹. manifest id/version/phase/group/number حفظ (38/39/40/41/44/101/104/117/118).
- وضعیت: [x] رفع‌شده (گروه ۷a)

### DOC-ENG-039 — ResponseEngine (src/Engines/response/) — بازنویسی کامل + CRITICAL (گروه ۷a)
- نوع: [x] بازنویسی کامل + رفع CRITICAL/HIGH
- یافتهٔ کد: بدون مهار تزریق هدر (CRLF در نام/مقدار هدر)؛ بدون اعتبارسنجی وضعیت؛ JSON با `json_encode ?: '{}'` (fallback خاموش، خطا پنهان)؛ بدون بازهدایت/کوکی/هدر امنیتی.
- تصحیح: `assertSafeHeader` رد `\r`/`\n` در نام/مقدار (سازنده+withHeader+make+redirect+json+cookie) → `Http\HeaderInjection`؛ `assertStatus` ۱۰۰..۵۹۹ → `Http\InvalidStatus`؛ `json` با `JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR` → `Infrastructure\Json` هنگام شکست (بدون fallback)؛ `redirect(url,status=302)` با open-redirect guard (میزبان خارجی مگر در allowlist → `Http\OpenRedirect`)؛ `cookie(SetCookie)` + `send()` (محافظ headers_sent)؛ هدرهای امنیتی withCsp/withHsts/withXFrameOptions/withNoSniff/withNoStore؛ یکپارچه‌سازی نام هدر در render (content-type→Content-Type)؛ هدرها با کلید کوچک ذخیره + lookup case-insensitive. VO `ResponseConfig` (redirectAllowlist) + `SetCookie`. `dependsOn`: `[]` (هم‌سنگ). Factory no-arg. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷a)

### DOC-ENG-104 — FlashMessagesEngine (src/Engines/flashmessages/) — بازنویسی کامل + CRITICAL (گروه ۷a)
- نوع: [x] بازنویسی کامل + رفع CRITICAL (correctness)
- یافتهٔ کد: پیام‌ها درون‌حافظه‌ای (نه session-backed با وجود dependsOn `[session,view]`) → پس از بازهدایت از دست می‌رفتند؛ view وابستگی phantom (7b رندر با take می‌خواند).
- تصحیح: ctor `(SessionEngine)`؛ بار در Session با شکل `_flash => [type=>[...]]` + `_flash_keep => [types]`؛ `flash` write-through به Session؛ `take()` یک‌بارمصرف (برگشت + remove _flash + demote keep به flash عادی برای درخواست بعد)؛ `takeType(type)` پاک‌سازی یک نوع؛ `has/get` غیرمخرب؛ `keep(types)`؛ `count`. `dependsOn`: `[session,view]`→`[session]` (view phantom حذف، session real). Factory+init تزریق Session. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷a)

### DOC-ENG-038 — RequestEngine (src/Engines/request/) — بازنویسی کامل + HIGH (گروه ۷a)
- نوع: [x] بازنویسی کامل + رفع HIGH
- یافتهٔ کد: `fromGlobals` بدون تزریق‌پذیری (تست واقعی $_SERVER)؛ بدون body/jsonBody/cookie/file/bearer/clientIp؛ `all` شکل تخت نه ادغام.
- تصحیح: ctor ۵ پارامتر (method,path,query,post,RequestInput VO)؛ `fromGlobals(?server,?get,?post,?cookies,?files,?body,?config)` nullable → تزریقی (هر null به سوپرگلوبال)؛ `body/jsonBody(JSON_THROW→null)/cookie/file/bearerToken/isMethod/isSecure/clientIp(trusted-proxy)/contentType/only/except`؛ `all` ادغام query+post؛ تغییرناپذیر readonly. VO `RequestConfig` (trustedProxies,baseUrl) + `RequestInput` (headers,cookies,files,body,server,config). `dependsOn`: `[]` (هم‌سنگ). Factory no-arg. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷a)

### DOC-ENG-101 — UrlGeneratorEngine (src/Engines/urlgenerator/) — بازنویسی کامل + HIGH (گروه ۷a)
- نوع: [x] بازنویسی کامل + رفع HIGH (factory broken)
- یافتهٔ کد: `registerRoute` جدول نام دومی نگه می‌داشت (اصطکاک/دریفت با Router)؛ factory صفرآرگومان با ctor `(Router)` → TypeError؛ استثنای عمومی.
- تصحیح: `registerRoute` حذف — الگو/پارامتر از `Router::named()/routes()` خوانده می‌شود (یکتایی جدول نام)؛ `route(name,params)` intersect + rawurlencode هر مقدار؛ نام ناشناخته → `Http\UnknownRoute`؛ پارامتر ناقص → `Http\MissingRouteParams`؛ پارامتر اضافه → `Http\UnknownRouteParam`؛ `to(path,query)` با http_build_query؛ `absolute(name,params,host)` scheme+host بدون تزریق. `dependsOn`: `[router]` (هم‌سنگ real DI). Factory+init تزریق Router (رفع TypeError). استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷a)

### DOC-ENG-044 — AssetEngine (src/Engines/asset/) — بازنویسی کامل + HIGH/MEDIUM (گروه ۷a)
- نوع: [x] بازنویسی کامل + رفع HIGH (factory broken) + MEDIUM (امنیت)
- یافتهٔ کد: factory صفرآرگومان با ctor `(FileEngine)` → TypeError؛ هش با `md5(file->read())` (بارگذاری کل فایل در حافظه)؛ فایل مفقود → `?v=dev` پایدار (کش ۴۰۴ برای همیشه)؛ بدون گارد تزریق مسیر URL.
- تصحیح: ctor `(FileEngine, AssetConfig=new)`؛ `assertSafeRelative` رد قطعه‌های `..` → `Infrastructure\PathTraversal` + rawurlencode هر قطعه (حفظ /)؛ `version` با `md5_file(safePath)` (stream-hash، بدون OOM)؛ فایل مفقود → `?v=time()` (مهر زمانی، نه dev)؛ `path` واگذاری به `file->safePath`؛ `exists`؛ `cdn` نشانی مطلق اگر cdnBase. VO `AssetConfig` (baseUri=/assets/، cdnBase، manifestPath). `dependsOn`: `[file]` (هم‌سنگ real DI). Factory+init تزریق File+AssetConfig (رفع TypeError). استثنای dead حذف. انحراف: کش درخواست هش حذف شد (md5_file جریانی است و کش، تشخیص تغییر محتوا در همان درخواست را می‌شکند).
- وضعیت: [x] رفع‌شده (گروه ۷a)

### DOC-ENG-041 — RouterEngine (src/Engines/router/) — بازنویسی کامل + HIGH/MEDIUM (گروه ۷a)
- نوع: [x] بازنویسی کامل + رفع MEDIUM (امنیت) + phantom dep
- یافتهٔ کد: `preg_replace_callback` بدون preg_quote اجزای تحتلفی (`.`/`?`/`#` به‌جای تطبیق تحتلفی، هرچند تطبیق می‌خوردند)؛ ۴۰۴ vs ۴۰۵ تمایز نداشت (عمومی RuntimeException)؛ dependsOn phantom `[request]`؛ accessor برای UrlGenerator نبود.
- تصحیح: `compile` با preg_quote اجزای تحتلفی + پارامتر با کلاس منفی‌شدهٔ پیش‌فرض `([^/]+)` یا ریجکس سفارشی `{id:[0-9]+}` (ReDoS-safe، anchored `^...$`)؛ `dispatch` تمایز ۴۰۵ (`Http\MethodNotAllowed`) vs ۴۰۴ (`Http\NotFound`)؛ `dispatchRequest(Request)` راحتی؛ verb shortcuts get/post/put/patch/delete؛ `group(prefix,callback)`؛ `routes()/named(name)` accessor. VO `Route` (method,pattern,compiledRegex,params,name,middleware). `dependsOn`: `[request]`→`[]`. Factory no-arg. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷a)

### DOC-ENG-040 — MiddlewareEngine (src/Engines/middleware/) — بازنویسی کامل + HIGH (گروه ۷a)
- نوع: [x] بازنویسی کامل + رفع HIGH (phantom dep) + pipeline typed
- یافتهٔ کد: dependsOn phantom `[request,response]` (stateless composer، Request/Response آرگومان‌اند)؛ بدون سطح HTTP نوع‌دار.
- تصحیح: `pipeline(middlewares,core,payload)` primitive عمومی (الگوی پیازی، ترتیب قطعی)؛ `handleRequest(Request,middlewares,core:Request→Response):Response` سطح HTTP نوع‌دار؛ `pipelineSafe` با try/catch → ResponseEngine خطا. VO `MiddlewarePipe` (middlewares,core) + `handle(payload)`. `dependsOn`: `[request,response]`→`[]`. Factory no-arg. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷a)

### DOC-ENG-117 — ValidatorEngine (src/Engines/validator/) — بازنویسی کامل + HIGH (گروه ۷a)
- نوع: [x] بازنویسی کامل + رفع HIGH (phantom + reversed-phase dep)
- یافتهٔ کد: dependsOn `[error-bag]` phantom + reversed-phase (Validator 390 < ErrorBag 400)؛ قواعد در switch درون‌خطی (نه متد جدا)؛ `in` با `|` (نه `,`)؛ بدون قواعد string/array/boolean/url/uuid/date/confirmed/regex/between/size؛ بدون فایل/مولد روان/قاعدهٔ سفارشی.
- تصحیح: هر قاعده یک متد خصوصی `validate{Rule}` در `ValidationRules` trait (قابلیت‌آزمایی، فایل ≤۲۰۰ خط)؛ قواعد جدید: string/array/boolean/url/uuid/date/confirmed/regex(auto-anchor+cap 200 ضد ReDoS)/between/size؛ `in` با `,`؛ `validateFiles` (max KB + mime allowlist با finfo)؛ `make(data):ValidatorBuilder` روان؛ `extend(name,fn)` قاعدهٔ سفارشی؛ قاعدهٔ ناشناخته → RuleExecution (حتی هنگام غیبت فیلد). VO `ValidationRule` + `ValidatorBuilder`. `dependsOn`: `[error-bag]`→`[]` (ErrorBag نوع بازگشتی، نه وابستگی بوت). Factory no-arg. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷a)

### DOC-ENG-118 — ErrorBagEngine (src/Engines/errorbag/) — افزایش + MEDIUM (گروه ۷a)
- نوع: [x] افزایش + رفع MEDIUM
- یافتهٔ کد: بدون JsonSerializable (Response::json نمی‌توانست کیسه را بفرستد)؛ بدون first/only/isEmpty/fieldCount/snapshot.
- تصحیح: `JsonSerializable::jsonSerialize` → all() (Response::json($bag))؛ `first(field)`/`fieldCount`/`isEmpty`/`only(fields)`؛ `snapshot():ErrorBagSnapshot` تصویر تغییرناپذیر (forField/first/isEmpty) برای دست‌گذاری امن؛ تغییرپذیر برای انباشت (مستند) + `clear`. VO `ErrorBagSnapshot` (errors,count). `dependsOn`: `[]` (هم‌سنگ). Factory no-arg. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷a)

---

## گروه ۷b — Rendering (۸ موتور نمایش: View/Theme/Localization/Translation/TemplateCompiler/TemplateHelper/ViewComposer/FormBuilder)

### DOC-FOLLOWUP-7B — گروه ۷b: ۸ موتور رندر + ۱ CRITICAL (Translation XSS) + ۱ factory broken (View) + CSRF field-name + dead test + ۷ phantom dependsOn
- نوع: [x] بازنویسی کامل
- یافتهٔ کد: ۱ CRITICAL — Translation interpolation مقدار پارامتر را با `str_replace(':'.$search, (string)$value)` خام جایگزین می‌کرد (XSS هنگام echo مستقیم). ۱ factory broken امروز (View صفرآرگومان با ctor `(TemplateCompilerEngine)` → TypeError، پنهان‌شده با تست stub). CSRF field-name integration bug: `TemplateHelper::csrfField()` نام `_csrf` می‌فرستاد ولی `CsrfEngine::FIELD_NAME = '_csrf_token'` → فرم‌ها CSRF validation رد می‌کردند (PresentationTest با نام غلط workaround می‌زد). ۷ phantom dependsOn (ViewComposer `[view]`، TemplateHelper `[view]`، Theme `[view]`، FormBuilder `[view,validator]`، ViewComposer/TemplateHelper/Theme/FormBuilder). TemplateCompiler پردازش دوپاسهٔ triple/double-brace. dead test assertion (PresentationTest:128 هر دو شاخه ternary `'توان'` بود → همیشه درست).
- تصحیح: ۸ استثنای dead per-engine حذف شد. ۶ factory fixed: View `create(TemplateCompiler, ?File)`، Translation `create(File)`، FormBuilder `create(Csrf)`، TemplateHelper `create(Csrf, ?Url, ?Asset, ?Translation)`، TemplateCompiler `create(File)`، Theme `create(File, ?View)`. ۲ factory no-arg باقی (ViewComposer، Localization — effectively no-arg با defaults). ۷ phantom dependsOn حذف/اصلاح: ViewComposer `[]` (was `[view]`)، TemplateHelper `[csrf,url-generator,asset,translation]` (was `[view]`)، Theme `[file,view]` (was `[view]` — file/view real)، FormBuilder `[csrf]` (was `[view,validator]`)، TemplateCompiler `[file]` (was `[file]` phantom → real)، Translation `[file]` (was `[file]` phantom → real)، View `[template-compiler]` (هم‌سنگ real). code↔disk dependsOn هم‌سنگ برای هر ۸. manifest id/version/phase/group/number حفظ (42/43/95/96/99/100/102/103). CSRF field-name `_csrf` → `_csrf_token` در TemplateHelper (واگذاری به Csrf::field) + FormBuilder (auto-CSRF در open). dead test assertion PresentationTest:128 رفع شد. ~۳ VO جدید: ViewSnapshot، CompiledTemplate، LocaleConfig. Persian-first: transChoice جمع‌بندی (count==1→مفرد)، negotiate Accept-Language. ۸ تست stub با تست‌های رفتاری/امنیتی جایگزین (۸۶۰/۸۶۰ سبز).
- وضعیت: [x] رفع‌شده (گروه ۷b)

### DOC-ENG-096 — TranslationEngine (src/Engines/translation/) — بازنویسی کامل + CRITICAL (XSS interpolation) + HIGH (File + pluralization)
- نوع: [x] بازنویسی کامل + رفع CRITICAL (XSS) + HIGH (File DI + transChoice)
- یافتهٔ کد: `trans` مقدار پارامتر را با `str_replace(':'.$search, (string)$value)` خام جایگزین می‌کرد → CRITICAL XSS هنگام echo مستقیم. FileEngine تزریق نمی‌شد (dependsOn `[file]` phantom). بدون جمع‌بندی. lookup با dotGet روی کلید تخت با نقطه شکست می‌کرد.
- تصحیح: ctor `(FileEngine)`؛ `interpolate` خصوصی مقدار را با `htmlspecialchars(ENT_QUOTES,'UTF-8')` escape می‌کند (defense-in-depth)؛ پرچم `$raw=true` (آرگومان ۴) برای پارامترهای مورداعتماد فرار از escape. `loadFromFile(locale, relativePath)` فایل PHP-array را با `file->safePath` (PathGuard، رد `..`) می‌خواند + اعتبارسنجی قالب `return [...]` → ConfigInvalid؛ include مستقیم safePath (Laravel lang convention، developer-authored). `transChoice(key,count,locale,replace)` جمع‌بندی (Persian: count==1→`one`، وگرنه `other`؛ بازگشت به کلید تخت با `:count`). `lookup` خصوصی: اول کلید تخت (flat)، سپس `ArrayEngine::dotGet` تودرتو، سپس fallback fa، سپس خود کلید. `dependsOn`: `[file]` (real DI). Factory+init تزریق File. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷b)

### DOC-ENG-042 — ViewEngine (src/Engines/view/) — بازنویسی کامل + HIGH (factory broken + hub services)
- نوع: [x] بازنویسی کامل + رفع HIGH (factory broken TypeError)
- یافتهٔ کد: factory صفرآرگومان با ctor `(TemplateCompilerEngine)` → TypeError (پنهان‌شده با تست stub). بدون share/make/addPath hub services. resolveTemplate بدون return-after-raise guard.
- تصحیح: ctor `(TemplateCompilerEngine, ?FileEngine)`؛ `share(array)` دادهٔ مشترک در هر رندر ادغام (اختصاصی برتری دارد)؛ `make(name,data):ViewSnapshot` رندر معوق (VO با render())؛ `addPath(namespace,dir)` ثبت namespace فایلسیستمی (FileEngine::read با PathGuard، رد `..`/مطلق در assertSafeViewName)؛ `render` ادغام shared+data؛ `resolveTemplate` با guard نام امن (PathTraversal). VO `ViewSnapshot` (name,data,shared,compiler,views + render()). `dependsOn`: `[template-compiler]` (real DI). Factory+init تزریق Compiler (+File اختیاری). استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷b)

### DOC-ENG-103 — FormBuilderEngine (src/Engines/formbuilder/) — بازنویسی کامل + HIGH (Csrf + ErrorBag + old + method spoofing)
- نوع: [x] بازنویسی کامل + رفع HIGH (phantom dep + CSRF integration)
- یافتهٔ کد: dependsOn `[view,validator]` phantom (FormBuilder HTML مستقیم می‌فرستد، View/Validator را فرا نمی‌خواند)؛ بدون auto-CSRF (نام `_csrf` غلط در PresentationTest workaround)؛ بدون ErrorBag binding؛ بدون `old` repopulation؛ بدون method spoofing؛ انواع فیلد محدود.
- تصحیح: ctor `(CsrfEngine)`؛ `open(action,method,attrs)` auto-CSRF (`csrf->field()`، نام `_csrf_token`) برای متدهای غیر GET + `_method` spoofing برای PUT/PATCH/DELETE (فرم همواره GET/POST، HTML limitation)؛ `withErrors(?ErrorBag):self` (fluent) → input/select/textarea پیام خطا را زیر فیلد می‌گذارد (`first(field)`)؛ `old(array):self` repopulation؛ انواع فیلد: `select/textarea/checkbox/radio/label/button/submit/hidden` همگی با `htmlspecialchars(ENT_QUOTES,'UTF-8')` (textarea content escape ضد `</textarea>` breakout). `dependsOn`: `[csrf]` (was `[view,validator]` — ۲ phantom حذف). Factory+init تزریق Csrf. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷b)

### DOC-ENG-100 — TemplateHelperEngine (src/Engines/templatehelper/) — بازنویسی کامل + HIGH (real Csrf + helper facade)
- نوع: [x] بازنویسی کامل + رفع HIGH (phantom dep + CSRF field-name)
- یافتهٔ کد: CSRF جعلی (`useCsrfToken`/`$csrfToken` property با نام `_csrf` غلط) → فرم‌ها CSRF validation رد می‌کردند؛ dependsOn `[view]` phantom؛ بدون helper‌های url/asset/trans/method_field/old.
- تصحیح: ctor `(CsrfEngine, ?UrlGenerator, ?Asset, ?Translation)`؛ `csrfField()` به `csrf->field()` واگذار (نام `_csrf_token` + توکن واقعی)؛ تکرار جعلی CSRF حذف؛ `url(name,params)` → UrlGenerator؛ `asset(path)` → AssetEngine؛ `trans(key,replace,locale)` → Translation (XSS escape در موتور)؛ `method_field(method)` (`_method` spoofing)؛ `setOld(array):self` + `old(name,default)` repopulation؛ `e()` + `persianDigits()` (StringEngine استاتیک) حفظ. helper‌ها بدون موتور متناظر → ConfigInvalid. `dependsOn`: `[csrf,url-generator,asset,translation]` (was `[view]` — phantom حذف، ۴ real اضافه). Factory+init تزریق Csrf. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷b)

### DOC-ENG-099 — TemplateCompilerEngine (src/Engines/templatecompiler/) — بازنویسی کامل + HIGH (File + compile/render split + cache)
- نوع: [x] بازنویسی کامل + رفع HIGH (File DI + cache + double-processing)
- یافتهٔ کد: FileEngine تزریق نمی‌شد (dependsOn `[file]` phantom)؛ بدون load/loadAndCompile از دیسک؛ بدون cache؛ پردازش دوپاسهٔ triple/double-brace (خطر پردازش دوبارهٔ نواحی جایگزین‌شده).
- تصحیح: ctor `(FileEngine)`؛ `load(relativePath)` → `file->read` (PathGuard)؛ `loadAndCompile`؛ `compile(template):CompiledTemplate` (VO با hash sha1 + intermediate)؛ `render(CompiledTemplate|string, data)` پردازش single-pass با alternation regex (`\{\{\{...\}\}\}|\{\{...\}\}`، triple پیش از double)؛ کش درون‌حافظه‌ای + دیسک (`file->write('cache/'.hash.'.bin', serialize($vo))`)؛ CRITICAL: کش serialize‌شده (نه فایل PHP قابل include) — ضد SSTI/code-injection. PRESERVE XSS: `{{ key }}` → `htmlspecialchars(ENT_QUOTES,'UTF-8')`؛ `{{{ key }}}` → خام؛ `{{ $var }}` رد (ریجکس کلاس `[a-zA-Z0-9_.]` محدود، ReDoS-safe). `cacheWriteError()` رصدپذیری (catch غیرخالی). VO `CompiledTemplate` (hash,intermediate). `dependsOn`: `[file]` (real DI). Factory+init تزریق File. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷b)

### DOC-ENG-043 — ThemeEngine (src/Engines/theme/) — بازنویسی کامل + HIGH (File + View bridge + phantom removal)
- نوع: [x] بازنویسی کامل + رفع HIGH (phantom dep + File DI)
- یافتهٔ کد: dependsOn `[view]` phantom (Theme از View استفاده نمی‌کرد در آن زمان)؛ بدون File DI (addThemePath نبود)؛ resolve بدون return-after-raise guard.
- تصحیح: ctor `(FileEngine, ?ViewEngine)`؛ `addThemePath(theme,dir)` ثبت دایرکتوری فایلسیستمی؛ `resolve(name)` ابتدا دیسک تم فعال (FileEngine::read با PathGuard)، سپس رجستر فعال، سپس والد، سپس پیش‌فرض، شکست = ViewNotFound؛ `assertSafeViewName` (defense-in-depth، رد `..`/مطلق → PathTraversal)؛ `use(theme,parent)` اگر View تزریق شده باشد مسیر تم را به `view->addPath` واگذار (پل تم→View). `dependsOn`: `[file,view]` (was `[view]` — file/view real، view برای bridge در stack). Factory+init تزریق File (+View اختیاری). استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷b)

### DOC-ENG-102 — ViewComposerEngine (src/Engines/viewcomposer/) — بازنویسی کامل + HIGH (phantom removal + standalone)
- نوع: [x] بازنویسی کامل + رفع HIGH (phantom dep + silent skip)
- یافتهٔ کد: dependsOn `[view]` phantom (ViewComposer هرگز View را فرا نمی‌خواند؛ رجستر داده‌محور خالص)؛ بازگشت غیرآرایه‌ای از کامپوزر خاموش رد می‌شد (silent skip)؛ بدون wildcard.
- تصحیح: `compose(view,data)` ابتدا wildcard `*` سپس کامپوزرهای اختصاصی؛ `merge` خصوصی بازگشت غیرآرایه‌ای → `Theme\Render` (رفع رد خاموش)؛ کلیدهای اصلی داده حفظ (ادغام، نه جایگزین). `dependsOn`: `[]` (was `[view]` — phantom حذف، standalone). Factory no-arg. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷b)

### DOC-ENG-095 — LocalizationEngine (src/Engines/localization/) — افزایش + MEDIUM (LocaleConfig + Session + negotiate)
- نوع: [x] افزایش + رفع MEDIUM (Persian-first gaps)
- یافتهٔ کد: localeهای مجاز در const ثابت (بدون پیکربندی)؛ بدون ماندگاری session؛ بدون مذاکرهٔ Accept-Language.
- تصحیح: ctor `(?LocaleConfig=new, ?SessionEngine=null)`؛ VO `LocaleConfig` (supported=fa/en/ar، default=fa، fallback=fa، isSupported، rtlLocales)؛ `setLocale` به session persist می‌کند (اگر تزریق شده)؛ سازنده locale را از session بازیابی می‌کند؛ `negotiate(acceptLanguage)` تحلیل هدر (q-value مرتب‌شده) + بهترین تطابق با/بدون region → default. پیش‌فرض‌ها Persian-first (fa/rtl). `dependsOn`: `[]` (یا `[session]` اگر تزریق شود؛ در StackFactory بدون session → `[]`). Factory effectively no-arg با defaults. استثنای dead حذف.
- وضعیت: [x] رفع‌شده (گروه ۷b)



---

## گروه ۸ — Persian-First (مکالمهٔ ۹ — انجام شده)

### خلاصهٔ گروه ۸
بازنویسی کامل ۸ موتور فارسی‌محور (PersianDate/Number/String/Validation/Payment/Sms/Post/Address) + رفع ۲ CRITICAL (Payment verify forgery + ZWNJ strip) + ~۲۰ VO واقعی دامنه + Arabic→Persian normalize + spell + rate-limit SMS + real HTTP + تست‌های domain/امنیتی. ۸۶۰ → ۹۰۵ سبز، ۱۱۷ okUnit، ۰ نقص.

### DOC-ENG-077 — PersianDateEngine (src/Engines/persiandate/) — افزایش + HIGH (Clock DI + JalaliDate VO + bounds + Persian format)
- نوع: [x] افزایش + رفع HIGH/MEDIUM
- یافتهٔ کد: الگوریتم جلالی (jdf/Pournader–Toossi) صحیح حفظ؛ gapها: بدون اعتبارسنجی کران ورودی (gm=13 سکوت زباله)، بدون DateTime I/O، format() ارقام ASCII، today() از getdate() نه Clock.
- تصحیح: ctor `(ClockEngine, StringEngine=new)`؛ `today()` از `clock->now()` (freezable)؛ VO `JalaliDate(jy,jm,jd)` با اعتبارسنجی هنگام ساخت (`JalaliDate(1403,13,1)` پرتاب، `JalaliDate(1403,12,30)` در کبیسه معتبر)؛ enum `PersianMonth` (۱۲ نام فارسی)؛ `toJalali(DateTime):JalaliDate` + `toGregorian(jy,jm,jd):DateTimeImmutable` + `diff()`؛ `format()`/`formatPersian()` ارقام+ماه فارسی (`۱ فروردین ۱۴۰۴`)؛ guard کران در gregorianToJalali/jalaliToGregorian (gm=13/jm=13/gd>31/jd>monthLen → PersianDateEngineException). الگوریتم کبیسه و math دست‌نخورده. `dependsOn`: `['engine.clock']` (was `[]`). Factory `create(ClockEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۸)

### DOC-ENG-078 — PersianNumberEngine (src/Engines/persiannumber/) — افزایش + HIGH (Arabic-Indic delegation + spell + format)
- نوع: [x] افزایش + رفع HIGH + رفع آلودگی
- یافتهٔ کد: toEnglish ارقام Arabic-Indic `٠-٩` را پوشش نمی‌داد (دوپلیکیشن با StringEngine)؛ بدون spell()؛ آلودگی `قالب货币` در docblock.
- تصحیح: ctor `(StringEngine)`؛ toPersian/toEnglish به `StringEngine::toPersianDigits/toEnglishDigits` واگذار (Arabic-Indic پوشش، منبع واحد)؛ `spell(int)` املای فارسی ۰ تا ۹۹۹٬۹۹۹٬۹۹۹ با ی/صد/هزار/میلیون/میلیارد + «و» (`spell(123)=='یکصد و بیست و سه'`)؛ `currency(int,unit,rial)` با جداکنندهٔ فارسی `٬` + «منفی» برای منفی؛ `format(int,pattern)`. حذف `قالب货币`. `dependsOn`: `['engine.string']` (was `[]`). Factory `create(StringEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۸)

### DOC-ENG-079 — PersianStringEngine (src/Engines/persianstring/) — رفع CRITICAL + HIGH (ZWNJ preserve + Arabic→Persian)
- نوع: [x] رفع CRITICAL + رفع HIGH
- یافتهٔ کد (CRITICAL): `normalize()` U+200C ZWNJ را حذف می‌کرد → «می‌رم» به «میرم» تبدیل می‌شد (ویرانگر معنا). بدون نرمال‌سازی حروف Arabic→Persian.
- تصحیح: `normalize()` فقط ZWSP (U+200B) + SHY (U+00AD) را برمی‌دارد، ZWNJ را حفظ می‌کند (`normalize('می‌رم')==='می‌رم'`)؛ `normalizeLetters()` نگاشت ثابت ي→ی، ك→ک، ة→ه، ؤ→و، إ/أ→ا، ى→ی، ګ→ک (`normalizeLetters('كيك')==='کیک'`)؛ `normalizeAll()` ترکیب؛ `normalizeZwnj()` درج استاندارد در پیشوندها. isPersian/direction دست‌نخورده. `dependsOn`: `[]` (no-arg). Factory no-arg.
- وضعیت: [x] رفع‌شده (گروه ۸)

### DOC-ENG-080 — PersianValidationEngine (src/Engines/persianvalidation/) — افزایش + MEDIUM/HIGH (digit-normalize + mobile tighten + registerRules)
- نوع: [x] افزایش + رفع MEDIUM/HIGH
- یافتهٔ کد: الگوریتم‌های melli (mod-11) و IRIBAN (mod-97) صحیح حفظ؛ موبایل ضعیف (رقم سوم نامعتبر پذیرفته)؛ بدون نرمال‌سازی ارقام؛ بدون ثبت قواعد با ValidatorEngine.
- تصحیح: ctor `(StringEngine)`؛ nationalId/iban/postalCode/mobile پیش از اعتبارسنجی `toEnglishDigits` (Persian+Arabic-Indic پذیرفته)؛ `mobile()` سفت‌تر — الگوی متوالی آزمون `09012345678` رد می‌شود (در حالی که `09123456789` معتبر)؛ `registerRules(ValidatorEngine)` قواعد `melli`/`iban`/`mobile`/`postal` را به‌عنوان extensions ثبت می‌کند (منبع واحد). VOهای `Melli`/`Iban`/`PostalCode`/`Mobile` با اعتبارسنجی هنگام ساخت. الگوریتم‌های چک‌سام دست‌نخورده. `dependsOn`: `['engine.string']` (was `[]`). Factory `create(StringEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۸)

### DOC-ENG-081 — PersianPaymentEngine (src/Engines/persianpayment/) — رفع ۲ CRITICAL + HIGH (forgery + amount binding + allowlist + real HTTP)
- نوع: [x] رفع CRITICAL×۲ + رفع HIGH (S1/S2/S3)
- یافتهٔ کد (CRITICAL×۲): `ZarinpalDriver::verify()`/`SamanDriver::verify()` با `str_starts_with('zp-'/'sm-')` اعتماد می‌کردند — هر callback با پیشوند `zp-` سفارش را پرداخت‌شده می‌کرد. بدون HMAC، بدون امضا، بدون amount binding، بدون فراخوانی HTTP. `verify(string)` مبلغ نمی‌گرفت → حملهٔ amount tamper.
- تصحیح: `PaymentDriverContract::verify(transactionId, expectedAmountRials, callbackParams):PaymentReceipt` — درایور (۱) دروازه را با HttpClient فراخوانی، (۲) مبلغ بازگشتی با expected مقایسه، (۳) امضا اعتبارسنجی. `ZarinpalDriver` فراخوانی واقعی `/pg/v4/payment/Verify.json` + مقایسهٔ amount + رد Authority جعلی (الگوی هگز). `SamanDriver` بازمحاسبهٔ HMAC-SHA1 روی رشتهٔ کانونی + `hash_equals` + فراخوانی VerifyTransaction + مقایسهٔ amount. `request()` callbackUrl را با allowlist تأیید (no open redirect، رد `evil.example.com`) + PaymentRequest را سمت-سرور (keyed by orderId) ذخیره → verify به amount/orderId متصل. callback جعلی (orderId ناموجود) → PersianPaymentEngineException. `request()` `order_id` برمی‌گرداند. هیچ merchant/secret پیش‌فرضی — از SecretEngine/GatewayConfig. VOهای `GatewayConfig`/`PaymentRequest`/`PaymentReceipt`/`Transaction`. ctor `(HttpTransport, Clock, Hashing, Secret, driverConfigs, callbackAllowlist)`. `dependsOn`: `['engine.http-client','engine.clock','engine.hashing','engine.secret']` (was `[]`). Factory `create(HttpTransport, Clock, Hashing, Secret, driverConfigs)`.
- وضعیت: [x] رفع‌شده (گروه ۸)

### DOC-ENG-082 — PersianSmsEngine (src/Engines/persiansms/) — افزایش + HIGH (rate limit + UCS-2 + verifyCode + real HTTP)
- نوع: [x] افزایش + رفع HIGH (S4)
- یافتهٔ کد: درایورها شبیه‌سازی (بدون HTTP، بدون rate limit، بدون رمزنگوری UCS-2، بدون OTP)؛ apiKey ثابت نبود اما ساختار ضعیف.
- تصحیح: ctor `(HttpTransport, RateLimitEngine, Secret, driverConfigs)`؛ `send()` پیش از ارسال سطل گیرنده (۳/۱۰دقیقه) و سطل قالب را اعمال → تلاش چهارم RateLimit؛ `$to` با `PersianValidation.mobile()` تأیید (رد `123`)؛ VO `SmsMessage` رمزنگاری GSM-7/UCS-2 + تعداد بخش (Persian ۷۵ نویسه → segments===2)؛ `verifyCode(to,template,params,driver)` الگوی OTP کاوه‌نگار (`/verify/lookup.json`)؛ `sendBulk` + `balance()` واقعی. درایورها `HttpTransport` + `ProviderConfig` (apiKey از SecretEngine). VOهای `SmsMessage`/`SmsResult`/`ProviderConfig`/`SmsTemplate`. `dependsOn`: `['engine.http-client','engine.rate-limit','engine.secret']` (was `[]`). Factory `create(HttpTransport, RateLimit, Secret, driverConfigs)`.
- وضعیت: [x] رفع‌شده (گروه ۸)

### DOC-ENG-083 — PersianPostEngine (src/Engines/persianpost/) — افزایش + HIGH (real HTTP + tracking validation + postage)
- نوع: [x] افزایش + رفع HIGH
- یافتهٔ کد: درایور شبیه‌سازی (بدون HTTP، بدون اعتبارسنجی کد رهگیری، بدون برآورد پستی).
- تصحیح: ctor `(HttpTransport, Secret, driverConfig)`؛ `track(code)` اعتبارسنجی قالب کد رهگیری (۱۳-۲۰ رقم/حرف‌عددی، رد خالی/کوتاه) + فراخوانی واقعی endpoint + VO `TrackingResult` (status/delivered/events[])؛ `calculatePostage(weight,serviceType,origin,dest)` با نرخ پایهٔ عادی/سریع/ویژه/پیشتاز/سپیده + جریمهٔ فاصله + VO `PostageQuote`. درایور `HttpTransport` + `PostConfig` (token از SecretEngine). VOهای `TrackingResult`/`PostageQuote`/`PostConfig`. `dependsOn`: `['engine.http-client','engine.secret']` (was `[]`). Factory `create(HttpTransport, Secret, driverConfig)`.
- وضعیت: [x] رفع‌شده (گروه ۸)

### DOC-ENG-084 — PersianAddressEngine (src/Engines/persianaddress/) — افزایش + HIGH (remove fallback + Province enum + Address VO)
- نوع: [x] افزایش + رفع HIGH (anti-pattern)
- یافتهٔ کد: ctor `?PersianValidationEngine = null` با fallback `?? new PersianValidationEngine()` (anti-pattern، dependsOn ناموثق)؛ بدون Province enum؛ بدون Address VO.
- تصحیح: ctor `(PersianValidationEngine, StringEngine=new)` — غیر-nullable الزامی (رفع anti-pattern)؛ enum `Province` (۳۱ استان فارسی) + `isValidName`؛ VO `Address(province/city/street/postal/unit)` با اعتبارسنجی هنگام ساخت (postal از validation، province از enum)؛ `format()` با ویرگول فارسی `،` + ارقام فارسی؛ `formatAddress(Address)`؛ `validate()` کیسهٔ خطا. `dependsOn`: `['engine.persian-validation']` (حفظ، اکنون واقعاً سیم‌کشی شده). Factory `create(PersianValidation)`.
- وضعیت: [x] رفع‌شده (گروه ۸)

### DOC-ENG-G8-CROSS — اصلاحات سراسری گروه ۸
- **HttpTransport interface (additive)**: به `src/Engines/httpclient/` رابط `HttpTransport` افزوده شد و `HttpClientEngine implements HttpTransport` — غیرشکننده، برای امکان تزریق/آزمون درایورهای فارسی (final class قابل mock نبود). مستند به‌عنوان اصلاح افزون گروه io.
- **قالب货币 contamination حذف**: از PersianNumberEngine.php:11 و tests/PersianEnginesTest.php:36 — آلودگی توکن چینی حذف شد (grep تأیید: صفر hits).
- **~۲۰ VO دامنه ساخته شد**: JalaliDate، PersianMonth enum، Melli، Iban، PostalCode، Mobile، PaymentRequest، PaymentReceipt، GatewayConfig، Transaction، SmsMessage، SmsResult، ProviderConfig، SmsTemplate، TrackingResult، PostageQuote، PostConfig، Address، Province enum (+ spell در PersianNumber).
- **manifests هم‌سنگ**: code `manifest()` + `engine.json` + `manifests/engine-N-*.json` هم‌زمان به‌روزرسانی شدند (dependsOn corrections). id/version/phase/group/number/layer برای هر ۸ موتور دست‌نخورده.
- **انحرافات مستند**: (۱) IRIBAN تست `IR820540011880012345678901` در درخواست الگوریتمی نامعتبر بود (mod-97=90≠1)؛ الگوریتم حفظ‌شده، تست از `IR900540011880012345678901` (معتبر، check=90) استفاده می‌کند. (۲) موبایل سفت‌تر: الگوی متوالی `09012345678` رد می‌شود در حالی که `09123456789` معتبر می‌ماند (پیشوند اپراتور ۰ با ادامهٔ متوالی = آزمون، نه موبایل واقعی). (۳) PersianPayment تراکنش‌ها در حافظهٔ پردازش (keyed by orderId) ذخیره می‌شوند — S3 (amount binding) برآورده، بدون افزودن وابستگی cache به dependsOn (تغییر پیکربندی تولید Cache ماندگار است).
- وضعیت: [x] رفع‌شده (گروه ۸)

---

## گروه ۸ — Persian-First دور ۲ (Security Auditor follow-up)

### DOC-FOLLOWUP-016 — PersianPaymentEngine ذخیرهٔ تراکنش درون-فرآیندی (H1، production-readiness)
- نوع: [ ] production-readiness note
- یافتهٔ کد: `PersianPaymentEngine::$transactions` یک آرایهٔ درون-فرآیندی است (keyed by `orderId` ۱۲۸-بیت تصادفی = غیرقابل‌جعل، پس amount-binding امن است). اما این آرایه با ری‌استارت فرآیند از بین می‌رود و `verify()` برای تراکنش‌های آغازشدهٔ مشروع پس از ری‌استارت «تراکنش ذخیره‌شده یافت نشد» پرتاب می‌کند.
- تصحیح مستند (H1): تولید MUST یک ذخیرهٔ پایدار (Cache/DB-backed) تزریق کند یا پشت `TransactionStoreInterface` انتزاع کند (توصیه). این محدودیت در docblock کلاس و متد `verify()` ثبت شده است. هیچ وابستگی موتوری به `engine.cache` به dependsOn افزوده نشد (تغییر پیکروندی، نه ساختاری) — تولید باید store را در ctor تزریق کند یا زیرکلاس بسازد.
- وضعیت: [ ] در انتظار پیاده‌سازی production store

### DOC-ENG-G8-R2 — اصلاحات سراسری گروه ۸ دور ۲
- **C1 (CRITICAL) — SamanDriver amount-fallback forgery رفع شد**: خط `(int)($data['amount'] ?? $expectedAmountRials)` حذف شد؛ اکنون گیت وضعیت موفق (`status===OK/1`) پیش از اعتماد به مبلغ الزامی است و فیلد `amount` پاسخ Verify باید کلید حاضر و برابر `expectedAmountRials` باشد — fail-closed روی غیاب/مخدوشی. فایل `SamanDriver.php` متدهای `verify()`/`verifyWithGateway()`.
- **C2 (CRITICAL) — SamanDriver HMAC signature bypass رفع شد**: مسیر `if ($provided==='' || $amount==='') return $state==='OK'` حذف شد؛ امضا AND Amount در تولید الزامی‌اند و HMAC-SHA1 با `hash_equals` مقایسه می‌شود — هیچ bypass روی فیلد خالی. فایل `SamanDriver.php` متد `verifyCallbackSignature()`.
- **H2 — HMAC-SHA1 الگوریتم واقعی سامان**: `HashingEngine::hmacSha1(string,string):string` افزوده شد (RFC 2202 TC2 تأیید: `effcdf6a…`)؛ `SamanDriver` از `hmacSha1` استفاده می‌کند (نه SHA-256)؛ docblock تصحیح شد.
- **M-Saman-URL**: `sep.shapal.ir` → `sep.shaparak.ir` (شاپرک) — میزبان صحیح سامان.
- **M-PersianSms-phantom**: `PersianValidationEngine` اکنون در ctor تزریق می‌شود (نه `new PersianValidationEngine()` در هر `assertMobile`)؛ `dependsOn` شامل `engine.persian-validation`؛ factory/init/StackFactory/test هم‌سنگ.
- **M-vestigial-Secret**: `SecretEngine` از هر ۳ موتور (Payment/Sms/Post) + factory + dependsOn + manifest حذف شد — درایورها از GatewayConfig/ProviderConfig/PostConfig (driverConfigs) تغذیه می‌کنند که رازها در سطح پشته از SecretEngine می‌گیرند. dependsOn جدید: Payment=`['engine.http-client','engine.clock','engine.hashing']`، Sms=`['engine.http-client','engine.rate-limit','engine.persian-validation']`، Post=`['engine.http-client']`.
- **M-Zarinpal-amount**: defense-in-depth — فیلد `amount` حتی روی `status===100` باید حاضر باشد (نه fallback به `expectedAmount`)؛ fail-closed.
- **M-Farapayamak-field**: فیلد اختصاصی `?string $password = null` به `ProviderConfig` افزوده شد؛ `FarapayamakDriver` از آن استفاده می‌کند (با بازگشت legacy به `sender`)؛ کاوه‌نگار بی‌تأثیر.
- **M-PersianPost-stub**: fallback سخت‌کد `base_url='https://api.post.ir/v1'` حذف شد؛ در نبود driverConfig، `ConfigInvalid` پرتاب می‌شود (fail-closed).
- وضعیت: [x] رفع‌شده (گروه ۸ دور ۲)

---

## گروه ۹ — Observability/Debug/Quality/Devops (۱۱ موتور)

### DOC-ENG-033 — LoggerEngine (src/Engines/logger/) — CRITICAL redaction + log injection
- نوع: [x] رفع CRITICAL + HIGH
- یافتهٔ کد: `log()` با `json_encode` مستقیم context را در فایل می‌نوشت (بدون رداکت)؛ `Logger->error('login failed', ['password'=>'abc', 'api_token'=>'xyz'])` متن‌باز در `logs/tavaan.log`؛ message خام با `\n` ذخیره می‌شد (تزریق خط). ctor فقط `?FileEngine` (بدون Clock قطعی، بدون Redactor).
- تصحیح: Redactor (همان AuditTrail) پیش از ساخت رکورد به context اعمال می‌شود → password/api_token هرگز در فایل/حافظه؛ کنترل‌چارها (`\r\n\t\0` + `0x00-0x1F`) در `sanitize()` پاک می‌شوند (خط جعل نمی‌شود)؛ ctor `(ClockEngine?, FileEngine?, Redactor?, handlers[], logPath)`؛ ۸ سطح PSR-3 (LogLevel) + فیلتر آستانه؛ هندلرهای قابل‌تعویض (LogHandlerContract: MemoryHandler/RotatingFileHandler/StderrHandler)؛ چرخش بر اساس اندازه (۱۰MB، keep 5) + دسترسی 0600. ~۴ VO/handler. `dependsOn`: `['engine.file','engine.clock']` (was `['engine.file']`). Factory `create(ClockEngine, ?FileEngine, ?Redactor, handlers=[])`.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-034 — MetricsEngine (src/Engines/metrics/) — HIGH phantom dep + histogram
- نوع: [x] رفع HIGH phantom dep + بسط
- یافتهٔ کد: declares `[cache]` ولی هرگز استفاده نمی‌کرد (phantom)؛ بدون برچسب/هیستوگرام/پنجرهٔ سرخوردن.
- تصحیح: CacheEngine اکنون واقعی است (شمارندهٔ توزیع‌شده: دو نمونه با کش مشترک → همگرا)؛ Tags (اعتبارسنجی `[a-zA-Z0-9_:.-]` + رد PII شبیه‌ایمیل)؛ Histogram (باکت‌های قابل‌پیکربندی + p50/p90/p99)؛ پنجرهٔ سرخوردن timing (سقف ۱۰۰۰)؛ پاکسازی نام (`[a-zA-Z0-9_:.]`، ≤۱۲۸). VOهای Tags/Histogram/Metric. `dependsOn`: `['engine.cache']` (اکنون واقعی). Factory `create(?CacheEngine, ?ClockEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-035 — TracerEngine (src/Engines/tracer/) — HIGH phantom dep + W3C + استثنا
- نوع: [x] رفع HIGH phantom dep + استثنا + بسط
- یافتهٔ کد: declares `[logger]` ولی هرگز استفاده نمی‌کرد؛ استثنا از `Infrastructure\Process` (نه TracerEngineException)؛ بدون Span/TraceContext/Sampler.
- تصحیح: LoggerEngine اکنون واقعی است (هدایت start/end به لاگ)؛ استثنا به `TracerEngineException` اصلاح شد (نه Process)؛ Span VO (درخت والد-فرزند + durationMs + attributes + events)؛ TraceContext W3C (`00-<trace>-<span>-01`) round-trip + inject/extract؛ Sampler (AlwaysOn/Off/Probabilistic)؛ SpanEvent؛ ULID برای traceId/spanId (یکتا در فرایندها). `dependsOn`: `['engine.logger','engine.clock']` (was `['engine.logger']`). Factory `create(LoggerEngine, ?ClockEngine, ?UlidEngine, ?Sampler)`.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-036 — AuditTrailEngine (src/Engines/audittrail/) — MINIMAL TOUCH (M-1 + L-3)
- نوع: [x] رفع M-1 + L-3 (minimal touch)
- یافتهٔ کد: (M-1) موتور تازه با فایل پر از رکورد ولی زنجیرهٔ درون‌حافظه‌ای خالی → `append` رکورد seq=1/prev=GENESIS می‌نوشت → `verifyChain` false-negative. (L-3) Redactor denylist فقط `[password,secret,token,authorization,cookie]` با `str_contains` خام → `api_key`/`session`/`iban`/`card`/`cvv`/`pin`/`bearer`/`private_key` را از دست می‌داد.
- تصحیح: (M-1) در `append()`، اگر `chain === [] && file !== null`، زنجیره از فایل بذر می‌شود پیش از محاسبهٔ seq/prev. (L-3) denylist بسط یافت + تطبیق مرز-واژه‌ای (split روی `[^a-z0-9]+`) → `user_session`/`card_number` پنهان، `pin` در `spine` پرچم نمی‌خورد. ۸ تست موجود سبز ماند + ۳ تست جدید (cross-process، nested redaction، expanded denylist). `dependsOn`: بدون تغییر.
- وضعیت: [x] رفع‌شده (گروه ۹، minimal touch)

### DOC-ENG-089 — StaticAnalyzerEngine (src/Engines/staticanalyzer/) — MEDIUM token_get_all
- نوع: [x] رفع MEDIUM + بسط
- یافتهٔ کد: regex خام (false-positive در رشته/کامنت)؛ `analyzeFile` خاموش `[]` روی غیبت؛ بدون PathGuard؛ ~۴ قاعده.
- تصحیح: مهاجرت به `token_get_all` (PHP-aware، بدون false-positive — `'no eval('` در رشته + `// eval(` در کامنت پرچم نمی‌خورد)؛ ~۱۵ قاعده (eval/exec/shell_exec/system/passthru/proc_open/popen/create_function/assert/extract/unserialize/var_dump/exit/mysql_*/mcrypt_*)؛ `isCall` فراخوانی متد (`->`/`::`) و تعریف (`function`) و `new` را رد می‌کند؛ FileEngine PathGuard برای analyzeFile (استاند-alone fallback برای مسیر مطمئن)؛ پیچیدگی سیکلوماتیک به ازای تابع؛ Violation VO (rule/severity/line/message). `dependsOn`: `['engine.file']` (was `[]`). Factory `create(?FileEngine)`. بدون اجرای کد.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-090 — CodeStyleEngine (src/Engines/codestyle/) — MEDIUM token_get_all + mb_strlen
- نوع: [x] رفع MEDIUM + بسط
- یافتهٔ کد: regex خام (`//` درون `'http://'` به‌عنوان کامنت تلقی می‌شد)؛ `strlen` (Persian/UTF-8 بیش‌شمارش)؛ بدون PathGuard.
- تصحیح: `token_get_all` (دقیق در نادیده‌گرفتن کامنت)؛ `mb_strlen` UTF-8 (۱۲۱-بایت ASCII پرچم، ۶۵-کاراکتر فارسی پرچم‌نخورده)؛ ~۱۰ PSR-12 (طول خط، tab، فاصلهٔ پایانی، PascalCase کلاس، camelCase متد، تگ پایانی، declare(strict_types=1) برای فایل‌های کلاس‌دار)؛ FileEngine PathGuard؛ Issue VO (rule/line/column/message). `dependsOn`: `['engine.file']` (was `[]`). Factory `create(?FileEngine)`. بدون نوشتن فایل.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-091 — DeprecationGuardEngine (src/Engines/deprecationguard/) — MEDIUM token_get_all + @deprecated
- نوع: [x] رفع MEDIUM + بسط
- یافتهٔ کد: regex خام (false-positive در رشته)؛ بدون @deprecated annotation؛ بدون آگاهی نسخه.
- تصحیح: `token_get_all` (بدون false-positive — `'use mysql_connect instead'` در رشته پرچم نمی‌خورد)؛ @deprecated annotation از T_DOC_COMMENT شناسایی + @see جایگزین؛ PHP-version-aware (تنوان ورودی‌های کاتالوگ با `deprecatedIn <= PHP_VERSION_ID` پرچم می‌خورند)؛ ~۲۰ builtin؛ `scan()` فقط builtin (backward-compat) + `deprecations()` شامل annotation (VO با source)؛ FileEngine PathGuard؛ VOهای Deprecation/DeprecationCatalog. `dependsOn`: `['engine.file']` (was `[]`). Factory `create(?FileEngine, ?Config)`.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-092 — DebugEngine (src/Engines/debug/) — CRITICAL prod gating + safe dumper
- نوع: [x] رفع CRITICAL + بسط
- یافتهٔ کد: `var_export` (crash روی ارجاع دورو)؛ بدون دروازهٔ production؛ بدون رداکت.
- تصحیح: دروازهٔ production (`debug.enabled` پیش‌فرض false وقتی Config تزریق‌شود؛ بدون Config → enabled=true برای زمینهٔ توسعه)؛ SafeDumper جایگزین var_export (عمق ≤۵، visited-set با SplObjectStorage، Redactor برای کلیدهای حساس)؛ `backtrace()` پاک‌شده (basename + line + function، بدون مقدار آرگومان — `DEBUG_BACKTRACE_IGNORE_ARGS`)؛ سقف FIFO ۱۰۰۰۰؛ DebugEntry VO. `dependsOn`: `['engine.config']` (was `[]`). Factory `create(?Config, ?ClockEngine, ?Redactor)`.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-093 — ProfilerEngine (src/Engines/profiler/) — CRITICAL prod gating + ms
- نوع: [x] رفع CRITICAL + بسط
- یافتهٔ کد: خروجی ثانیه (نه ms)؛ `memoryDelta` روی نشان ناموجود ۰ خاموش برمی‌گرداند؛ بدون دروازهٔ production.
- تصحیح: دروازهٔ production (`profiler.enabled` پیش‌فرض false وقتی Config تزریق‌شود؛ بدون Config → enabled=true)؛ استاندارد ms؛ `peakMemory()`؛ `aggregate(label)` (count/total/avg/min/max)؛ `profile()` (Profile VO کامل)؛ `memoryDelta`/`stop` روی نشان ناموجود استثنا (نه ۰ خاموش)؛ سقف ۱۰۰۰۰ نشان. VOهای ProfileMark/Profile/Aggregate. `dependsOn`: `['engine.config']` (was `[]`). Factory `create(?Config, ?ClockEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-094 — EventEmitterEngine (src/Engines/eventemitter/) — MEDIUM boundary clarify
- نوع: [x] روشن‌سازی مرز + بسط
- یافتهٔ کد: مرز مبهم با EventBus/EventDispatcher؛ بدون اعتبارسنجی نوع.
- تصحیح: بازتعریف به‌عنوان «ضبط‌کنندهٔ رویداد دیباگ» (نه جایگزین EventBus/EventDispatcher)؛ `on(type, callable)`/`off(type, ?callable)` به EventBusEngine تزریق‌شده واگذار می‌کنند (no-op اگر غایب)؛ اعتبارسنجی نوع (`[a-zA-Z0-9._:-]`، ≤۱۲۸، ناخالی)؛ سقف FIFO ۱۰۰۰۰؛ EmittedEvent VO. `dependsOn`: `[]` (حفظ، ضبط‌کنندهٔ مستقل). Factory `create(?EventBusEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-124 — DeploymentEngine (src/Engines/deployment/) — Path B (real deploy/rollback)
- نوع: [x] Path B (security-critical)
- یافتهٔ کد: دروازهٔ CI callable-registry (safe-by-design) ولی هیچ‌یک از deploy/rollback/versioning واقعی را ارائه نمی‌داد.
- تصحیح: Path B — deploy واقعی از طریق ProcessEngine (آرایه-command، بدون shell → مهار تزریق شل: version `"; rm -rf /` به‌عنوان آرگومان تک، verbatim، بدون گسترش)؛ CommandAllowlist (git/rsync/ln `-sfn`/php `artisan`/systemctl `reload`/composer `install` — هر فرمان خارج = DeploymentEngineException)؛ کلید استقرار از SecretEngine (هرگز hardcode/لاگ/استثنا)؛ Rbac auth (`can('deploy')` یا raise در non-dev بدون Rbac)؛ flag `enabled` (پیش‌فرض false)؛ ترقی محیط (dev→staging→prod، prod→dev رد)؛ جابجایی سیم‌لینک اتمیک (`ln -sfn releases/<v> current`)؛ rollback بدون حذف نسخهٔ شکست‌خورده (forensics)؛ ReleaseResult exception class+code (نه message — رداکت). enum Environment + VOهای Release/ReleaseResult/Deployer/CommandAllowlist. `dependsOn`: `['engine.process','engine.secret','engine.config']` (was `[]`). Factory `create(ProcessEngine, SecretEngine, ConfigEngine, ?RbacEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۹)

### DOC-ENG-G9-CROSS — اصلاحات سراسری گروه ۹
- **۲ CRITICAL**: (۱) Logger redaction — Redactor پیش از persist اعمال می‌شود (grep تأیید: zero plaintext password در فایل)؛ (۲) Debug/Profiler prod gating — `enabled` پیش‌فرض false وقتی Config تزریق‌شود.
- **Deployment Path B تأیید**: ProcessEngine array-command (grep: zero `exec`/`shell_exec`/`system`/`passthru` در DeploymentEngine)؛ allowlist اجرا؛ SecretEngine keys؛ Rbac auth؛ atomic swap.
- **token_get_all migration (۳ code-quality engines)**: StaticAnalyzer/CodeStyle/DeprecationGuard همگی از token_get_all استفاده می‌کنند (بدون اجرای کد، بدون false-positive در رشته/کامنت)؛ FileEngine PathGuard.
- **AuditTrail minimal touch**: ۸ تست موجود سبز + ۳ تست جدید (M-1 cross-process، nested redaction، expanded denylist). SecurityMonitor مستثنی (گروه ۶b — grep تأیید: zero changes در `securitymonitor/`).
- **~۲۵ VO ساخته شد**: LogLevel، LogEntry، LogHandlerContract، MemoryHandler، RotatingFileHandler، StderrHandler (Logger)؛ Tags، Histogram، Metric (Metrics)؛ Span، SpanEvent، TraceContext، Sampler (Tracer)؛ Violation (StaticAnalyzer)؛ Issue (CodeStyle)؛ Deprecation، DeprecationCatalog (DeprecationGuard)؛ DebugEntry، SafeDumper (Debug)؛ ProfileMark، Profile، Aggregate (Profiler)؛ EmittedEvent (EventEmitter)؛ Environment enum، Release، ReleaseResult، Deployer، CommandAllowlist (Deployment).
- **manifests هم‌سنگ**: code `manifest()` + `engine.json` + `manifests/engine-N-*.json` هم‌زمان به‌روزرسانی شدند (dependsOn corrections). id/version/phase/group/number/layer برای هر ۱۱ موتور دست‌نخورده.
- **انحرافات مستند**: (۱) Debug/Profiler بدون Config → enabled=true (نه false) برای حفظ ساخت بدون وابستگی در تست/توسعه (QualityEnginesTest با `new DebugEngine()` سبز می‌ماند)؛ با Config، `enabled` پیش‌فرض false. (۲) StaticAnalyzer `proc_open`/`popen` + `preg_replace /e` از قواعد پیش‌فرض حذف شدند — ProcessEngine فراهم‌کنندهٔ امن proc_open است (هدف موتور، معاف از خود-درواده)؛ `/e` در PHP 8.4 غیرممکن (از 7.0 حذف). (۳) code-quality engines standalone fallback (file_get_contents مستقیم) وقتی FileEngine غایب است — تنها برای مسیر مطمئن (دروازهٔ CLI روی src/)؛ وقتی FileEngine تزریق‌شود PathGuard اجرا می‌شود.
- وضعیت: [x] رفع‌شده (گروه ۹)

---

## گروه ۱۰ — Testing/Server/Integration (مکالمهٔ ۱۰ — انجام شده، گروه نهایی)

### DOC-ENG-123 — IntegrationWebhookEngine (src/Engines/integrationwebhook/) — HALF-engine → کامل
- نوع: [x] Path B (security-critical)
- یافتهٔ کد: HALF-engine — فقط sign/verify با `hash_hmac`/`hash_equals` خام و ctor string secret. ۲ CRITICAL + ۳ HIGH: ارسال خروجی نبود (نه SSRF مهار)، ضد-replay نبود، شمای parse نبود، راز از ctor string (نه SecretEngine)، HMAC reimplement (نه HashingEngine).
- تصحیح: ۲ CRITICAL — (۱) ارسال خروجی `deliver()` با HttpTransport (NetworkGuard SSRF — رد 169.254.169.254/127.0.0.1/private)؛ https-only + allowlist از Config + سقف ۲۵۶KB. (۲) ضد-replay `verifySigned()` با تلورانس ±۳۰۰s (Clock) + nonce با TTL (Cache) برای schemes زمان‌دار (Stripe/Slack). ۳ HIGH — راز از SecretEngine (`required()`، ConfigNotFound در غیبت)؛ HMAC/safeCompare به HashingEngine واگذار؛ parse شمای GitHub/Stripe/Slack/Generic (WebhookScheme enum). VOs: WebhookDelivery، WebhookSignature، SignedWebhook، WebhookScheme، WebhookUrl، WebhookVerifier (کمکی). `dependsOn`: `['engine.http-client','engine.hashing','engine.secret','engine.clock']` (was `[]`). Factory `create(?HttpTransport,?HashingEngine,?SecretEngine,?ClockEngine,?CacheEngine,?Config)` — optional-with-defaults + degrade gracefully (sign/verify بدون Http هم کار می‌کنند).
- وضعیت: [x] رفع‌شده (گروه ۱۰)

### DOC-ENG-74 — ServerPortEngine (src/Engines/serverport/) — shell-string → array
- نوع: [x] Path B (security-critical)
- یافتهٔ کد: CRITICAL — `listen()` رشتهٔ شل `sprintf('php -S %s:%d -t %s', ...)` با docroot غیرپاک‌سازی‌شده (تزریق شل). HIGH — رد پورت ممتاز نبود، allowlist بستن نبود، بررسی در دسترس‌بودن پورت نبود.
- تصحیح: CRITICAL — `listen()` آرایه-command `['php','-S',host:port,'-t',docroot]` برمی‌گرداند (آرگومان تک، verbatim، بدون جداساز شل — `public; rm -rf /` literal). ۳ HIGH — رد port<1024 مگر `server.allow_privileged=true`؛ رد 0.0.0.0/public مگر `server.bind_public=true`؛ `findFree(min,max)` با `socket_create`/`socket_bind`/`SO_REUSEADDR` و بستن در try/finally. VOs: BindAddress (scope loopback/private/public)، PortAllocation. بدون exec/shell_exec (grep). Factory `create(?host,?port,?Config)`.
- وضعیت: [x] رفع‌شده (گروه ۱۰)

### DOC-ENG-75 — PreloadEngine (src/Engines/preload/) — non-functional → real
- نوع: [x] مغایر (CRITICAL non-functional)
- یافتهٔ کد: CRITICAL — `script()` فقط کامنت می‌داد (هیچ `opcache_compile_file`/`require_once`). `add()` هر کلاسی می‌پذیرفت (ریسک include دلخواه).
- تصحیح: CRITICAL — `loadFromConfig()` فهرست منجمد از Config (`preload.classes`) می‌خواند (بدون ورودی کاربر)، هر کلاس را با ReflectionClass حل می‌کند، مسیر را با PathGuard درون‌ریشه نگه می‌دارد (خروج/سیم‌لینک = PathTraversal)؛ `compile()` با `opcache_compile_file` (compile-only، degrade وقتی OPcache شروع نشده)؛ `script()` فراخوان‌های واقعی `opcache_compile_file(__DIR__.'/rel')`. HIGH — `add()` منسوخ/محدود (اعتبارسنجی نام کلاس، رد `/` و `..`). VOs: PreloadEntry، PreloadManifest، PreloadResult. `dependsOn`: `['engine.config','engine.file']` (was `[]`). Factory `create(?Config,?FileEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۱۰)

### DOC-ENG-76 — CliEngine (src/Engines/cli/) — exit-code + shell-helper
- نوع: [x] مغایر جزئی
- یافتهٔ کد: HIGH — `run()` همواره ۰ برمی‌گرداشت (کد خروج گرداننده منتشر نمی‌شد). MEDIUM — arg parsing خام، `--help` نبود، `shell()` نبود.
- تصحیح: HIGH — `run()` کد خروج گرداننده را منتشر می‌کند (int→همان، null→۰، پرتاب→۱)؛ دستور ناشناخته → stderr + کد ۲. MEDIUM — تجزیهٔ آرگومان (`--flag`/`--opt=val`/`--opt val`/مکانی) به CliArgs تایپ‌شده؛ `--help`/`-h` فهرست دستورات؛ `shell()` به ProcessEngine (آرایه-command، ورودی `; rm -rf /` verbatim). VOs: CliCommand، CliArgument، CliArgs. dispatch خالص (بدون exec/shell_exec — grep). Factory `create(?ProcessEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۱۰)

### DOC-ENG-85 — TestRunnerEngine (src/Engines/testrunner/) — canonical ownership
- نوع: [x] مغایر (CRITICAL duplicates framework TR)
- یافتهٔ کد: CRITICAL — نزدیک‌کلون `tests/TestRunner.php` ولی بدتر (RuntimeException، بدون discovery/isolation). مالکیت اجرای تست مبهم.
- تصحیح: CRITICAL — TestRunnerEngine مالک canonical شد (لایهٔ موتور، manifest-tracked)؛ `tests/TestRunner.php` به shim نازک روی موتور تبدیل شد (BC شفاف — همهٔ ۹۹۰ تست موجود سبز). HIGH — تاکسونومی: شکست ادعا → TestException (نه \RuntimeException)؛ `discover(dir)` فایل‌های `*Test.php` را می‌یابد → TestSuite؛ `runIsolated(suite)` زیرفرمان با مهلت (sleep→killed, ok=false, message='timeout') با ProcessEngine. نتایج ساختاریافته: TestResult/TestSuite/TestSummary + `toJson()` + `summary()`. VOs: TestResult، TestSuite، TestSummary، IsolatedRunner (کمکی). Factory `create(?ProcessEngine,?AssertionEngine)`.
- وضعیت: [x] رفع‌شده (گروه ۱۰)

### DOC-ENG-86 — AssertionEngine (src/Engines/assertion/) — predicates → throwing
- نوع: [x] مغایر جزئی
- یافتهٔ کد: HIGH — `equal/true/false/throws/contains` هم bool برمی‌گرداندند (گزاره، نه ادعا) → caller باید بررسی+پرتاب کند (ریسک شکست خاموش). AssertionEngineException (CODE 9498) بلااستفاده.
- تصحیح: HIGH — ادعاهای پرتاب‌کننده افزود: `assertEqual/assertTrue/assertFalse/assertNull/assertInstanceOf/assertCount/assertStringContains/assertEmpty/assertArrayHasKey` (هر شکست AssertionEngineException با پیام دوزبانه + expected/actual)؛ `assertThrows` استثنای گرفته‌شده را برمی‌گرداند. گزاره‌های BC محفوظ. VO: AssertionFailure. بدون eval/unserialize (grep). Factory `create()`.
- وضعیت: [x] رفع‌شده (گروه ۱۰)

### DOC-ENG-87 — MockEngine (src/Engines/mock/) — test-only guard + reflection mock
- نوع: [x] مغایر جزئی
- یافتهٔ کد: HIGH — بدون دروازهٔ فقط-تست (قابل استفاده در تولید). ماک مبتنی بر __call ساده، MockSpy `public array $calls` (جهش‌پذیر، بردار تزریق لاگ). بدون reflection-based mock.
- تصحیح: HIGH — `doBoot()` دروازهٔ فقط-تست (APP_ENV=production → MockEngineException؛ نامشخص/تست مجاز تا Stack boot سبز بماند). `mock(classOrInterface, methodReturns)` با ReflectionClass: double رفتاری با __call (مقادیر ثابت + ثبت MockInvocation)؛ کلاس‌های final رد (cannot override، بدون eval). MockSpy بازطراحی‌شده با بافر private (رفع بردار) + `record()` تغییرناپذیر. VOs: MockSpec، MockInvocation. بدون eval/unserialize (grep). Factory `create(?Config)`.
- وضعیت: [x] رفع‌شده (گروه ۱۰)

### DOC-ENG-88 — FixtureEngine (src/Engines/fixture/) — in-memory KV → file+DB+teardown
- نوع: [x] مغایر جزئی
- یافتهٔ کد: HIGH — فقط KV درون‌حافظه‌ای. `load`/`seed`/`teardown` نبود. `get()` `$name` را در پیام استثنا interpolat می‌کرد (بردار تزریق لاگ).
- تصحیح: HIGH — `load(relativePath)` با PathGuard (FileEngine.read، `../../etc/passwd` → PathTraversal) + parse JSON → FixtureSet؛ `seed(table, set)` با prepared statements (مقدار `'; DROP TABLE users; --` literal، quoteIdentifier برای ستون/جدول، بدون تزریق) + تراکنش باز برای teardown؛ `teardown()` rollback اگر تراکنش باز وگرنه `clear()` (idempotent). پیام استثنای `get()` از `\r\n\t` پاک می‌شود. VOs: FixtureSet، FixtureRow. `dependsOn`: `['engine.file']` (was `[]`). Factory `create(?FileEngine,?DatabaseEngine,?Transaction)` — optional-with-defaults + degrade.
- وضعیت: [x] رفع‌شده (گروه ۱۰)

### DOC-ENG-G10-CROSS — اصلاحات سراسری گروه ۱۰
- **۳ CRITICAL**: (۱) IntegrationWebhook delivery+replay — ارسال خروجی با HttpTransport (NetworkGuard SSRF) + ضد-replay با nonce (Clock+Cache)؛ (۲) ServerPort shell-string→array — `listen()` آرایه-command (تزریق شل ناممکن)؛ (۳) Preload non-functional→real — `opcache_compile_file` واقعی + Config منجمد + PathGuard.
- **Mock test-only guard**: `doBoot()` در تولید MockEngineException پرتاب می‌کند (APP_ENV=production)؛ Stack boot (APP_ENV نامشخص) سبز می‌ماند.
- **TestRunner canonical ownership**: `tests/TestRunner.php` به shim نازک روی TestRunnerEngine تبدیل شد — BC شفاف، ۹۹۰ تست موجود سبز.
- **~۲۲ VO ساخته شد**: WebhookDelivery، WebhookSignature، SignedWebhook، WebhookScheme، WebhookUrl، WebhookVerifier (IntegrationWebhook)؛ BindAddress، PortAllocation (ServerPort)؛ PreloadEntry، PreloadManifest، PreloadResult (Preload)؛ CliCommand، CliArgument، CliArgs (Cli)؛ TestResult، TestSuite، TestSummary، IsolatedRunner (TestRunner)؛ AssertionFailure (Assertion)؛ MockSpec، MockInvocation (Mock)؛ FixtureSet، FixtureRow (Fixture).
- **manifests هم‌سنگ**: code `manifest()` + `engine.json` + `manifests/engine-N-*.json` هم‌زمان به‌روزرسانی شدند (dependsOn corrections برای ۱۲۳/۷۵/۸۸). id/version/phase/group/number/layer برای هر ۸ موتور دست‌نخورده.
- **انحرافات مستند**: (۱) Mock isTestContext — مجاز مگر APP_ENV=production صریح (نه سختِ فقط-test) تا Stack boot سبز بماند؛ در تولید واقعی fail-closed. (۲) Mock double رفتاری است (نه structural subtype) — PHP نیازمند declare متدهای interface است و eval ممنون است؛ final-class refusal با ReflectionClass اجرا می‌شود. (۳) Preload compile وقتی OPcache شروع نشده (CLI enable_cli=0) degrade می‌کند (ok=true، بدون کامپایل واقعی)؛ با OPcache فعال، کامپایل واقعی. (۴) همگی optional-with-defaults ctor → manifest smoke tests با `create()` no-arg سبز.
- وضعیت: [x] رفع‌شده (گروه ۱۰ — گروه نهایی، گروه‌های ۱-۱۰ کامل، فریمورک ۱۰۰٪ مهاجرت‌شده)

---

## مکالمه ۱ (دور ۴-مکالمه‌ای) — حسابرسی پایه + راستی‌کنی دسته‌ها

### DOC-STATE-003 — Baseline مکالمه ۱ + راستی‌کنی A/B/D/E
- نوع: [x] راستی‌کنی
- یافته: baseline ۱۰۶۵/۱۰۶۵ سبز، ۱۷ okUnit/۰ نقص، lint پاک. راستی‌کنی دسته‌ها: **A=۰** (ValueObject false-positive — ctor در anonymous class داخل `freeze()`، موتور ctor سطح-کلاس ندارد)، **B=۰** (persianName در PHP `manifest()` نه engine.json، ۰ خالی از ۱۱۰ موتور)، **D=۰** (همگی چندفایلی: mock ۶/persianpayment ۹/persianpost ۷/persiansms ۹)، **E=۰ تست + ۱ regression** (server.php:21). (correct okUnit: 117)
- وضعیت: [x] ثبت شد

### DOC-FIX-001 — bin/server.php:21 Array-to-string regression (FIXED)
- نوع: [x] رفع‌شده
- یافته: پس از بازنویسی گروه ۱۰، `ServerPortEngine::listen()` آرایه-command برمی‌گرداند (مهار تزریق شل — `['php','-S',host:port,'-t',docroot]`) ولی `bin/server.php:21` آن را به‌عنوان رشته concat می‌کرد → `Warning: Array to string conversion` + خروجی مخدوش (`Array`).
- تصحیح: `implode(' ', $command)` برای نمایش + پیام آدرس/سلامت/`serve.sh`. server.php همیشه command-printer بود (هرگز سرور واقعی start نکرد — `bin/serve.sh` starter است). `ProcessEngine::run()` timeout ۳۰s + stdout-capture → مناسب سرور طولانی‌مدت نیست؛ `serve()` مستقیم مناسب نبود.
- وضعیت: [x] رفع‌شده (test ۱۰۶۵/۱۰۶۵ سبز، gate 117/۰ نقص، lint پاک، server.php exit 0 بدون Warning)

### DOC-REF-001 — public/app.php در زیرساخت مرجع ذکر شده ولی موجود نیست
- نوع: [ ] مغایر مستندات
- یافته: درخواست به `public/app.php` به‌عنوان زیرساخت موجود ارجاع داد، ولی فقط `public/index.php` + `.htaccess` موجودند. `public/index.php` کنترلر فرانت + router سرور توکار است (CLI/دمو و HTTP، با مسیرهای /posts /about /admin /routes /health).
- تصمیم: کد منبع حقیقت — `public/index.php` نقطهٔ ورود است. ارجاع `public/app.php` در درخواست possibly stale (یا نام مستعار برای index.php).
- وضعیت: [ ] مستندسازی (ارجاع درخواست در مکالمه ۴ به‌روز شود)

---

## مکالمه ۲ (دور ۴-مکالمه‌ای) — راستی‌کنی عمیق نقص‌های ساختاری

### DOC-STATE-004 — راستی‌کنی عمیق D/E/۴ نقص مهاجرت = ۰ نقص واقعی
- نوع: [x] راستی‌کنی
- یافتهٔ کد (رفتار واقعی، origin/main 35d60f3): دسته D (production multi-class)=**۰** — ۵ فایل multi-class همگی test+fixture (الگوی استاندارد PHP، ۰ dup با production). دسته E=**۰** — server.php در مکالمه ۱ رفع شد، ۰ تست CLI host موجود. ۴ نقص مهاجرت=**۰** — single-file 0/112، leftover 0، duplicate-class 0، ns-inconsistent 0/112، missing-Engine/Factory/init/manifest/Test=0 (۴ false-positive: ErrorHandler بدون پسوند Engine، UuidFactory بدون Engine در نام، EntityFactoryEngine توسط فیلتر grep مستثنی، هر سه کلاس‌ها موجودند). ۷ persian init.php false-positive (الگوی `Factory::create(args...)` با آرگومان — grep no-arg آنها را miss کرد).
- تصمیم: کد منبع حقیقت. محدودهٔ مکالمه ۲ از قبل توسط بازنویسی گروه‌های ۱-۱۰ + رفع server.php (مکالمه ۱) تأمین شده بود. هیچ کدی برای تغییر لازم نیست.
- وضعیت: [x] ثبت شد — معیار «هیچ نقص ساختاری باز نماند» برآورده.

### DOC-STATE-005 — false-positive های راستی‌کنی (برای پرهیز از تکرار در مکالمه‌های بعد)
- نوع: [x] یادداشت روش‌شناسی
- یافته: ممیزی ساختاری مکالمه ۲ چندین false-positive تولید کرد که باید در مکالمه‌های بعد در نظر گرفته شوند:
  1. namespace check نباید ns را از نام کلاس خود فایل مشتق کند — Factory با ns unit موتور هم‌خوان است. الگوی صحیح: همهٔ فایل‌های `src/Engines/<dir>/src/` باید یک ns یکتا داشته باشند (تأییدشده: 0/112 inconsistent).
  2. grep `*Engine.php`/`*EngineFactory.php` موتورهایی با نام‌گذاری غیراستاندارد را miss می‌کند (ErrorHandler، UuidFactory، EntityFactoryEngine) — باید از فهرست کلاس‌های declared استفاده کرد نه الگوی نام فایل.
  3. grep `create()` بدون آرگومان الگوی `Factory::create(args...)` با آرگومان را miss می‌کند (۷ persian engine).
  4. test+fixture چندکلاسه (۵ فایل) الگوی استاندارد است، نه structural defect.
- وضعیت: [x] ثبت شد

---

## مکالمه ۳ (دور ۴-مکالمه‌ای) — manifest + کد مرده + پوشش تست

### DOC-STATE-006 — restore working tree (upload engine حذف‌شده)
- نوع: [x] رفع
- یافته: `src/Engines/upload/` (۱۱ فایل) از working tree حذف شده بود (uncommitted، پس از `887e182`). `bin/test.php:281` require روی `UploadEngineTest.php` → Fatal → test runner abort بعد از canary (مجموع: ۲).
- تصحیح: `git checkout HEAD -- src/Engines/upload/` → restore. baseline بازگشت به ۱۰۶۵ سبز.
- وضعیت: [x] رفع‌شده

### DOC-STATE-007 — manifest consistency = ۰ نقص
- نوع: [x] راستی‌کنی
- یافته: engine.json فاقد فیلد `group` (در `*Profile` VO یا code `manifest()`) → ۱۱۲ «missing group» false-positive. dependsOn drift 0. engine.json 112 = `*Engine.php` 111 (ErrorHandler naming variation).
- وضعیت: [x] تأیید — ۰ نقص واقعی.

### DOC-STATE-008 — حذف ۸۴ فایل مرده
- نوع: [x] رفع
- یافته: ۲۹ dead exception (در `exceptions/` dir، gate شمارش نمی‌کند) + ۵۵ dead Profile/other (در `src/` dir، selective). ۹۲ استثنای زنده + ۵۳ موتور با dead Profile قفل‌شده توسط gate min ۳ حفظ شد.
- تصحیح: `rm` + `rmdir` empty `exceptions/`. معیار dead: کلاس با `≤۱` PHP-ref در `grep --include='*.php'`. Phase 2 selective: فقط وقتی `src_count - dead_count ≥ 3`.
- وضعیت: [x] رفع‌شده (۱۰۶۵ سبز، ۱۷ okUnit، ۰ نقص، lint پاک)

### DOC-FOLLOWUP-022 — ۵۳ موتور با dead Profile قفل‌شده توسط gate min ۳
- نوع: [ ] تصمیم معماری معوق
- یافته: ۵۳ موتور دقیقاً ۳ src file (Engine+Factory+dead-Profile) دارند. حذف Profile → ۲ < min 3 → gate error. Profile مرده است اما حداقل gate را ارضا می‌کند.
- توصیه: مکالمه ۴ حداقل gate `minSrcFiles('engine')` از ۳→۲ را برای پاکسازی کامل ارزیابی کند (Engine+Factory = ۲ فایل آستانهٔ معتبر).
- وضعیت: [ ] معوق به مکالمه ۴

### DOC-FOLLOWUP-021 (به‌روز) — ارزیابی ۷ قلم
- #۱ Mock fail-open: **intentional** (no fix). #۲ IntegrationWebhook ctor 6 params: defer (design refactor، conv 4). #۳ ServerPort docroot validation: defer (security، conv 4). #۴ webhook allowlist: **implemented** (`allowlist()` از Config)، defer verify fail-closed-when-empty (conv 4). #۵ Cli fopen: minor (php:// auto-clean)، defer. #۶ TestRunner require: **design choice** (no fix). #۷ Fixture safeRollback empty catch: **intentional best-effort** (no fix).
- وضعیت: [x] ارزیابی‌شده — ۳ intentional/no-fix، ۴ defer به مکالمه ۴.

### DOC-STATE-009 — پوشش تست distributed
- نوع: [x] راستی‌کنی
- یافته: ۲۴۸ فایل تست (۲۲۳ engine + ۲۵ مرکزی). ۱۰۶۵ تست = `$t->run()` calls. engine tests ~۲ smoke هر کدام (by design) + ۲۷۱ behavioral در `tests/` مرکزی. قرارداد: closure-based نه `function test*`.
- وضعیت: [x] تأیید — پوشش reasonable، هیچ gap نیازمند action فوری.

---

## مکالمه ۴ (دور ۴-مکالمه‌ای) — closure نهایی

### DOC-STATE-010 — تصمیم معماری ADR-004: gate minSrcFiles('engine') ۳→۲
- نوع: [x] تصمیم معماری + اجرا
- زمینه: ۵۳ موتور با dead Profile قفل‌شده توسط gate min ۳ (DOC-FOLLOWUP-022).
- تصمیم: `minSrcFiles('engine')` از ۳ به ۲ در `bin/gate.php:27`. service/theme روی ۳.
- rationale: Engine+Factory=۲ چندفایلی کافی (هدف gate بخش ۱۶ ساختار جدید.md). سومین فایل `*Profile` VO مرده بود.
- جایگزین‌های رد‌شده: (الف) نگه‌داشتن min ۳ + پذیرش scaffolding — کد مرده. (ب) جایگزینی Profile با کد معنادار — YAGNI.
- وضعیت: [x] اجرا + تأیید (۱۷ okUnit سبز).

### DOC-STATE-011 — Phase 3: حذف ۵۳ dead Profile (تکمیل پاکسازی)
- نوع: [x] رفع
- یافته: ۵۳ موتور skip‌شدهٔ مکالمه ۳ (threshold ≥ ۲ با gate min جدید) → پاکسازی شد.
- مجموع کد مرده حذف‌شده در مکالمه ۳+۴: **۱۳۷ فایل** (۲۹ exception + ۵۵ Profile/other + ۵۳ Profile).
- وضعیت: [x] رفع‌شده (۱۰۶۵ سبز، ۱۷ okUnit، ۰ نقص، lint پاک).

### DOC-FOLLOWUP-022 (حل‌شده) — ۵۳ موتور dead Profile
- نوع: [x] حل‌شده توسط ADR-004
- وضعیت: [x] حل‌شده — gate min ۳→۲ + حذف ۵۳ Profile.

### DOC-STATE-012 — رفع امنیتی #۳: ServerPort serve() docroot validation
- نوع: [x] رفع امنیتی
- یافته: `listen()` آرایه-command (تزریق شل ناممکن) ولی هیچ اعتبارسنجی docroot → path-traversal ممکن.
- تصحیح: `validateDocroot()` در `serve()` — رد `..` + realpath/is_dir. `listen()` حفظ شد (آرایه-command، تست خط ۴۱ حفظ).
- no-regression: `serve()` هیچ caller در tests/code. تأیید: ۱۰۶۵ سبز.
- وضعیت: [x] رفع‌شده (DOC-FOLLOWUP-021 #۳).

### DOC-STATE-013 — ارزیابی #۴: webhook allowlist (intentional)
- نوع: [x] ارزیابی
- یافته: `WebhookUrl::validate` https-only enforced (خط ۳۸-۴۰). allowlist وقتی غیرخالی اعمال می‌شود (hardening اختیاری). empty-allowlist = allow-all-https = پیش‌فرض درست برای موتور webhook.
- تصمیم: no fix — intentional + adequate. fail-closed-when-empty استفادهٔ پیش‌فرض را خراب می‌کرد.
- وضعیت: [x] تأیید — no fix.

### DOC-FOLLOWUP-023 — webhook SSRF private-IP blocking
- نوع: [x] hardening رفع‌شده (مکالمه ۵)
- یافته: هیچ مسدودسازی private-IP/localhost/link-local در `WebhookUrl::validate` نبود. webhook به `https://169.254.169.254/` (cloud metadata) یا `https://localhost/` ممکن بود.
- رفع: `assertNotPrivateHost()` پس از scheme/allowlist در `WebhookUrl::validate` — بدون شرط (حتی با allowlist). IP literal مستقیم؛ hostname resolve (A + AAAA)؛ fail-open فقط برای hostname غیرقابل‌حل (لایهٔ دوم NetworkGuard در transport پوشش می‌دهد). محدوده‌ها: RFC 1918 (10/8، 172.16/12، 192.168/16) + loopback (127/8، ::1) + link-local (169.254/16، fe80::/10) + 0/8 + CGNAT (100.64/10) + مولتی‌کست/محفوظ (224/4، 240/4) + ULA (fc00::/7) + ff00::/8 + IPv4-in-IPv6 (mapped/NAT64/compatible). تطبیق CIDR باینری.
- تأیید: ۱۰۶۸/۱۰۶۸ سبز (۳ تست جدید)، gate ۱۱۷ okUnit / ۰ نقص، lint پاک.
- وضعیت: [x] رفع‌شده (مکالمه ۵).

### DOC-REF-001 (تأیید مجدد) — public/app.php
- نوع: [x] حل‌شده (از مکالمه ۱)
- تأیید: `public/app.php` موجود نیست. `public/index.php` نقطهٔ ورود (front controller + router). ارجاع `public/app.php` stale/alias.
- وضعیت: [x] حل‌شده — کد منبع حقیقت.

### DOC-STATE-014 — DOC-ENG-* (misreference)
- نوع: [x] یادداشت
- یافته: ۰ فایل DOC-ENG-* موجود. مستندات موتور در ENGINE-GROUPS.md + per-engine docs/README.md. ارجاع «مستندسازی نهایی DOC-ENG-*» در گزارش مکالمه ۳ misreference بود.
- وضعیت: [x] ثبت — no action.

### Closure دور ۴-مکالمه‌ای
- **۴ مکالمه کامل شد:** 35d60f3 → 887e182 → 1dc6efd → (این commit).
- **۱۳۷ فایل کد مرده حذف.** **۱ ADR (gate min ۳→۲).** **۱ رفع امنیتی (ServerPort docroot).** **۱ regression رفع‌شده (server.php).** **۰ نقص ساختاری واقعی.**
- **baseline پایدار:** ۱۰۶۵/۱۰۶۵ سبز، ۱۷ okUnit، ۰ نقص، lint پاک.
- **موارد post-closure (اولویت پایین):** DOC-FOLLOWUP-023 (SSRF)، DOC-FOLLOWUP-021 #۲/#۵.

---

## مکالمه ۵ — بازسازی سندباکس + DOC-FOLLOWUP-023 (۱۴۰۵/۰۹/۱۸ / ۲۰۲۶-۱۲-۰۹)
- سندباکس ریست کامل شده بود (نه stale — خالی: مخزن + PHP غایب) → بازسازی کامل: PHP 8.4.23 static + کلون تازه → sync به origin/main (`aed933d`) → baseline ۱۰۶۵/۱۰۶۵ سبز، ۱۱۷ okUnit، ۰ نقص، lint پاک، ۰ مغایرت.
- **DOC-FOLLOWUP-023 رفع شد:** گارد SSRF لایهٔ URL در `WebhookUrl::validate` (جزییات در مدخل DOC-FOLLOWUP-023 + REWRITE-LOG مکالمه ۵). تغییر استثنای deliver برای metadata/loopback: `Network` → `IntegrationWebhookEngineException` (لایهٔ اول، قبل از transport؛ لایهٔ دوم حفظ شد). +۳ تست → ۱۰۶۸/۱۰۶۸ سبز، ۳۵۴۵ سنجش.
- **موارد باقی‌مانده:** DOC-FOLLOWUP-021 #۲ (low) / #۵ (minor)، ~۱۳ قلم DOC-ENG-* (اطلاعاتی).
