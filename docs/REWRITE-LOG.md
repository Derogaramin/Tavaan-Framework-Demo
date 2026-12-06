# گزارش بازنویسی موتورها — REWRITE-LOG

> هر مکالمه: یک گروه موتور، تیم ۶نقشه، روبریک ۸/۱۰. Coordinator ایجنت اصلی است.

---

## مکالمهٔ ۱ — گروه ۱ Core Utility — ۱۴۰۴/۰۹/۱۵ (۲۰۲۶-۱۲-۰۶)

### وضعیت واقعی مخزن (مبنا)
| شاخص | توصیف درخواست | **وضعیت واقعی (origin/main)** |
|---|---|---|
| تست | ۲۴۵ → ۱۰۴ مهاجرت → ۴۴ قرمز | **۴۵۳/۴۵۳ سبز** (مهاجرت ۱۰۴ موتور در نشست قبلی commit 8234995 انجام + ۴۴ قرمز/۴ نقص رفع شد) |
| okUnits | ۱۳ → ۱۱۷ | **۱۱۷** |
| موتورها | تک‌فایلی | **چندفایلی** (۱۱۲ unit dir) |
| HEAD | — | **f69abbf** (پایه) → 499697c (پس از گروه ۱) |

**تصمیم:** طبق اصل «وضعیت واقعی مبناست»، از origin/main (f69abbf، ۴۵۳ سبز) پیش رفتیم. «اولویت فوری ۴۴ قرمز/۴ نقص» از قبل رفع شده بود.

### یادداشت تطبیق (stale local)
- local در شروع مکالمه روی `4357336` (stale، ۱۸۸ سبز، ۷ okUnit، موتورهای تک‌فایلی) بود — پیش از مهاجرت نشست قبلی.
- نخستین بازنویسی گروه ۱ روی پایهٔ stale + مسیرهای تک‌فایلی `src/Engines/Utility/*.php` اعمال شد (commit 55d46d2) — منطق معتبر اما مسیرها روی origin وجود نداشتند (مهاجرت‌شده به چندفایلی).
- کشف: origin/main (f69abbf) پایهٔ واقعی است (۴۵۳ سبز، ۱۱۷ okUnit، موتورها در str/arr/json/number/date/math/clock/xml/).
- **اعمال مجدد:** reset به f69abbf + انتقال بهبودها به مسیرهای چندفایلی (تنظیم namespace/use) → commit 499697c. منطق یکسان (QG+Sec روی 55d46d2 تأیید کرده‌اند)؛ Coordinator re-application را مستقلاً تأیید کرد.

### گروه ۱ — Core Utility (۸ موتور)
واحدهای کار: StringEngine(52), ArrayEngine(53), JsonEngine(60), NumberEngine(54), DateEngine(55), MathEngine(59), ClockEngine(119), XmlEngine(61)

**چرخهٔ ۶نقشه:**
- Architect (Explore): تحلیل ۸ موتور + طرح + DoD → تأیید Coordinator.
- Implementer (general-purpose): پیاده‌سازی در شاخه ایزوله → 55d46d2 (stale base) → 499697c (re-application روی f69abbf).
- Test Engineer: ۱۷ آزمون لبه در tests/UtilityEdgeCasesTest.php + ثبت در bin/test.php.
- Quality Gate + Security Auditor (موازی، Explore): بازبینی مستقل با file:line.

**یافته‌ها:**
- CRITICAL: ۰ · HIGH: ۰ (بدون راه‌حل) → تأییدپذیر.
- MEDIUM: ۱ (XmlEngine::decode — snippet ۲۰۰-char در exception context؛ بهبود نسبت به payload کامل قبلی؛ پیگیری redaction در DOCS-BACKLOG DOC-FOLLOWUP-001).
- LOW: ۵ (غیربلاک‌کننده).

**امتیاز روبریک (Coordinator، میانگین دو بازبین):**
| محور | وزن | امتیاز |
|---|---|---|
| امنیت | ۲۵٪ | ۹.۴/۱۰ |
| معماری | ۲۵٪ | ۸.۹/۱۰ |
| صحت عملکردی | ۲۰٪ | ۸.۶/۱۰ (تأیید مستقل ۴۷۰/۴۷۰ سبز) |
| قابلیت نگهداری | ۲۰٪ | ۹.۰/۱۰ |
| آمادگی Production | ۱۰٪ | ۹.۳/۱۰ |
| **میانگین وزنی** | | **۹.۰/۱۰** |

هیچ محوری < ۷ (همه ≥ ۸.۶).

**تست‌ها:** ۴۵۳ → **۴۷۰/۴۷۰ سبز** (۱۷۰۰ سنجش) | gate: ۱۱۷ okUnit / **۰ نقص** | lint: ۰ خطا
**commit:** 499697c (main) | **push:** موفق
**تصمیمات طراحی:**
- ۷ موتور (غیر Xml) به AbstractEngine متصل + boilerplate ~۱۹۶ خط حذف (ریسک HIGH اصلی).
- clamp یک‌منبعی (Number کانونیک، Math delegate).
- DateEngine::diffDays اعتبارسنجی ISO + استثنای typed (PHP 8.4 `getLastErrors()` محافظ is_array).
- XmlEngine: LIBXML_NONET + depth cap 256 + libxml_clear_errors (XXE/DoS).
- ClockEngine: تزریق TZ + doShutdown unfreeze + useTimezone اعتبارسنجی.
- JsonEngine: JSON_THROW_ON_ERROR یکپارچه + $flags.
- MathEngine: رد غیرعددی در sum/average.
- ClockEngineTest: رفع guard (register قبل از boot — حفظ guard، بدون تضعیف).
- **مغایرت مستندات:** هیچ — مانیفست‌ها (id/version/phase/group/number) دست‌نخورده.
**وضعیت گروه:** [x] انجام شده — تأیید Coordinator (۹.۰/۱۰ ≥ ۸، CRITICAL=0، HIGH=0)

---

## مکالمهٔ ۲ — گروه ۲ IO & Filesystem — ۱۴۰۴/۰۹/۱۶ (۲۰۲۶-۱۲-۰۶)

### وضعیت پایه
origin/main (499697c، پس از گروه ۱): ۴۷۰/۴۷۰ سبز، ۱۱۷ okUnit، ۰ نقص. local همگام شد (درس‌اموخته از مکالمهٔ ۱).

### گروه ۲ — IO & Filesystem (۱۱ موتور)
واحدهای کار: FileEngine(6), StreamEngine(7), ProcessEngine(9), ArchiveEngine(10), ImageEngine(11), UploadEngine(12), CookieEngine(13), SlugEngine(57), UrlEngine(58), HttpClientEngine(8), UlidEngine(120)

**چرخهٔ ۶نقشه (۲ دور):**
- Architect (Explore): تحلیل ۱۱ موتور + طرح + DoD — **۳ CRITICAL + ۴ HIGH** شناسایی (C1 SSRF، C2 zip-slip/bomb، C3 forged-tmp، F1 symlink، F2/F3 FileEngine، I1 bomb، P2 secret-leak).
- Implementer دور ۱ (b44a97b): رفع ۳ CRITICAL + ۴ HIGH + پاکسازی exception-family + DI + ۱۴ آزمون.
- QG + Sec دور ۱ (موازی، Explore): **REJECT** — ۵ بلاک‌کننده (CRIT-1 IPv6/DNS-rebinding، HIGH-1 upload guard order، HIGH-2 cookie injection، manifest drift، dead code).
- Implementer دور ۲ (a5c911e): رفع ۵ بلاک‌کننده + URL redaction + deny-list extend + ۶ آزمون.
- QG + Sec دور ۲ (موازی): **APPROVE** — تأیید تجربی (filter_var IPv6 + curl DNS-fallback + cookie vectors).

**یافته‌ها (نهایی):**
- CRITICAL: ۰ · HIGH: ۰ (بدون راه‌حل) → تأییدپذیر.
- MEDIUM: ۲ (FileEngine TOCTOU روی read path — مستند؛ Archive OPSYS_UNIX-only symlink check — defense-in-depth).
- LOW: ۲ (IPv6 bracketing در buildResolveLines — robustness نه بای‌پس، تأیید تجربی؛ ProcessEngine docblock typo).

**امتیاز روبریک (Coordinator، میانگین دو بازبین دور ۲):**
| محور | وزن | امتیاز |
|---|---|---|
| امنیت | ۲۵٪ | ۹.۴/۱۰ |
| معماری | ۲۵٪ | ۸.۸/۱۰ |
| صحت عملکردی | ۲۰٪ | ۹.۰/۱۰ (تأیید مستقل ۴۹۱/۴۹۱ سبز) |
| قابلیت نگهداری | ۲۰٪ | ۸.۶/۱۰ (HttpClientEngine.execute ۵۲ خط/۶ پارامتر — private + default-valued، پیوندی به اصلاح CRIT-1) |
| آمادگی Production | ۱۰٪ | ۸.۸/۱۰ |
| **میانگین وزنی** | | **۹.۰/۱۰** |

حداقل محور ۷ (HttpClient.Maint — در آستانهٔ ≥۷، غیربلاک‌کننده).

**تست‌ها:** ۴۷۰ → **۴۹۱/۴۹۱ سبز** (۱۸۲۴ سنجش) | gate: ۱۱۷ okUnit / **۰ نقص** | lint: ۰ خطا
**commit:** b44a97b + a5c911e (main) | **push:** موفق
**تصمیمات طراحی کلیدی:**
- FileEngine → AbstractEngine + PathGuard (realpath + symlink-escape rejection + atomic write re-verify) — سخت‌گیری ۴ موتور (File/Stream/Archive/Upload).
- ArchiveEngine: per-entry extraction + zip-bomb caps (entries/size/ratio) + symlink skip.
- UploadEngine: `is_uploaded_file` guard **ابتدا** (قبل از read) + `move_uploaded_file` + `finfo_file` MIME + deny-list گسترده.
- HttpClientEngine: NetworkGuard (A+AAAA resolution + per-IP `FILTER_FLAG_NO_PRIV_RANGE|NO_RES_RANGE` + `CURLOPT_RESOLVE` pinning + per-hop re-pin) — بستن SSRF/DNS-rebinding/IPv6. `file://` حذف. SSL verify. redirect-cap reachable. URL redaction.
- ImageEngine: dimension cap (50M px) + memory budget + `@imagecreatefromstring`.
- ProcessEngine: redact command (basename + argc) + try/finally + drain pipes.
- CookieEngine: assertPath/assertDomain (reject `;`,`,` + `FILTER_VALIDATE_DOMAIN`) + HMAC sign/verify + CookieProfile.
- UrlEngine: parseStrict + isSafeRedirect. StreamEngine: mode allowlist. UlidEngine: strpos guard. SlugEngine: DI.
- **مغایرت مستندات:** dependsOn ۳ موتور اصلاح شد (httpclient/process: `[]`، upload: `["engine.file"]`) — هم در کد هم در manifests/*.json.
**وضعیت گروه:** [x] انجام شده — تأیید Coordinator (۹.۰/۱۰ ≥ ۸، CRITICAL=0، HIGH=0)
