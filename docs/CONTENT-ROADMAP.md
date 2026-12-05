# نقشهٔ راه پیاده‌سازی محتوا — Tavaan

> سند تکامل اسکلت چندفایلی Tavaan از پوستهٔ عمومی به واحدهای دارای هویت.
> مبنای زمان‌بندی: پس از گام مهاجرت ساختاری (ساختار جدید.md) و نخستین تست کاربر.

---

## ۱. وضعیت کنونی

| شاخص | مقدار |
| --- | --- |
| دروازهٔ CI | ۴۵۳/۴۵۳ سبز (۱۶۵۸ سنجش) |
| دروازهٔ ساختاری | ۱۱۷ واحد مهاجرت‌شده، ۰ نقص |
| موتورهای pending | ۰ (همهٔ ۱۱۲ موتور مهاجرت شدند؛ ۱۲۴ فعال در پشته) |
| کیت cms | هویت‌یافته — ۱۲ فایل src، ۱۰ آزمون |
| واحدهای app | هر ۵ واحد (blog/router/payment/official/cms-kit) هویت‌یافته + بسط |
| مسیریابی | `RouteRegistrar` با ۶ مسیر (//posts/posts/{slug}/about/admin/routes) + `/health` JSON |
| ویوها | `ViewRenderer` + ۷ قالب (home/posts/post/about/admin/routes/404) |
| رابط گرافیکی | کنترلر فرانت+router `public/index.php` (سرور توکار)؛ `/routes` فهرست همهٔ مسیرها |
| یکپارچه‌سازی | ۲ پل (BlogCmsBridge، CmsBlockAdapter) |
| دمو | `bin/demo.php` + `public/index.php` (وب + CLI) با خروجی HTML RTL |
| خود‌بارگذار مرکزی | اصلاح‌شده (تفهیم `Exceptions\`/`Contracts\`) |

۱۱۲ موتور مهاجرت‌شده به ساختار چندفایلی (همهٔ موتورها) + ۵ واحد app = ۱۱۷ واحد.

**خلاصهٔ فازها (نشست جاری):** فاز ۱ ✓ (مهاجرت ۴ موتور + بسط blog) ·
فاز ۲ ✓ (سیستم مسیریابی) · فاز ۳ ✓ (ویوها و رابط گرافیکی) ·
فاز ۴ ✓ (یکپارچه‌سازی مستندات) · فاز ۵ ✓ (خطایابی) · فاز ۶ ✓ (بازنویسی کامیت‌ها).
**نشست تکمیلی:** ✓ نهایی‌سازی مهاجرت ۱۰۴ موتور باقی‌مانده (okUnits ۱۳→۱۱۷) ·
✓ تمهید `php -S localhost:8000 -t public public/index.php` (router) ·
✓ دسترسی همهٔ مسیرها از رابط گرافیکی (`/routes`).

---

## ۲. یافته‌های بررسی (محتوای خالی/placeholder شناسایی‌شده)

| فایل/دسته | وضعیت | اقدام |
| --- | --- | --- |
| `app/Kits/cms-kit/*` | پوستهٔ عمومی | **انجام شد** — هویت کامل (فاز ۱) |
| `app/{Modules,Plugins,Services,Themes}/*/config/defaults.php` | `return []` | **انجام شد** — config واقعی (فاز ۱) |
| `app/{Modules,Plugins,Services,Themes}/*/docs/README.md` | ۳ خط اسکلت | **انجام شد** — docs واقعی (فاز ۱) |
| `src/Engines/uuid/config/defaults.php` | `return []` | **انجام شد** (فاز ۱) |
| `app/{blog,router,payment,official}/src/*` | کلاس‌های stub | فاز ۲ |
| `manifests/engine-*.json` (۱۲۴) | تک‌فایلی، pending | فاز ۳ |
| `config/profile.json` | واقعی (حداقلی) | فاز ۵ — گسترش پروفایل‌ها |
| آزمون‌های زمان‌حساس/زیرفرایندی | ویندوز شکننده | **انجام شد** — cross-platform (فاز ۱) |

---

## ۳. فازبندی نقشهٔ راه

### فاز ۱ — اصلاحات و هویت نخستین (انجام‌شده)

- اصلاح ۲ آزمون شکست‌خورده روی ویندوز (Tracer timing، standalone init با `PHP_BINARY` + `proc_open`).
- اصلاح باگ پنهان خود‌بارگذار (`Exceptions\`/`Contracts\` prefix).
- اصلاح drift مود فایل (۵۴۳ فایل به ۱۰۰۶۴۴).
- هویت‌بخشی به کیت **cms** (رجیستر نوع‌محتوا / مخزن محتوا / انتشاردهنده + چرخهٔ وضعیت).
- تکمیل config و docs چهار واحد app دیگر.

### فاز ۲ — هویت‌بخشی به ۴ واحد app (الگوی cms)

هر واحد با الگوی اثبات‌شدهٔ cms-kit (قرارداد اختصاصی + زیرسامانه‌ها + آزمون) توسعه می‌یابد:

| واحد | هویت هدف | وابستگی |
| --- | --- | --- |
| `blog` | ماژول وبلاگ: BlogEntity غنی (status/slug/author)، BlogUseCase (CRUD + انتشار)، اتصال به `ContentRepository` کیت cms | `kit.cms-kit` |
| `router-attribute-scanner` | پویش واقعی `ReflectionAttribute` برای `#[Route]`، تغذیه `RouterEngine::addRoute`، کش | `engine.router` |
| `payment-gateway` | دروازهٔ یکپارچه: درایورهای زرین‌پال/سامان (delegated به `PersianPaymentEngine`)، callback + idempotency، رخداد `payment.completed` | `engine.persian-payment`, `engine.outbox` |
| `official` | تم واقعی: رندر با `ViewEngine`، قالب نواحی (header/main/sidebar/footer)، دارایی‌های نسخه‌دار | `engine.view`, `engine.asset` |

**معیار پذیرش فاز ۲:** هر واحد ≥۵ فایل src، قرارداد اختصاصی غیرخالی، ≥۳ آزمون جدید، دروازهٔ CI سبز.

### فاز ۳ — مهاجرت ۱۲۴ موتور به چندفایلی

مکانیکی با `tavaan make:engine` + الگوی errorhandler/uuid. دسته‌بندی پیشنهادی برابر گروه‌ها:

1. هسته (kernel): autoloader/environment/config/container (۴).
2. ابزار (utility): string/array/number/math/date/json/clock/xml (۸).
3. ورودی/خروجی (io): file/stream/http-client/process/archive/image/upload/cookie/slug/url/ulid (۱۱).
4. ماندگاری (persistence + orm): ۱۹ موتور.
5. امنیت (security): ۱۸ موتور.
6. رخداد/صف (queue+event): ۱۳ موتور.
7. ارائه (presentation): ۱۷ موتور.
8. رصدپذیری (observability): ۴ موتور.
9. فارسی‌محور (persian): ۸ موتور.
10. هماهنگ‌کننده‌ها (coordination): ۷ موتور.
11. سرور/کیفیت/دامنه (server+quality+domain): باقی‌مانده.

**معیار پذیرش فاز ۳:** `bin/gate.php` گزارش «PENDING: 0» و ۱۲۴ واحد MIGRATED با ۰ نقص.

### فاز ۴ — یکپارچه‌سازی افقی

- cms ↔ blog: ماژول blog از مخزن محتوای cms تغذیه می‌شود.
- payment ↔ outbox: رخداد دامنهٔ `payment.completed` در `OutboxEngine` ثبت می‌شود.
- router ↔ router-engine: افزونهٔ پویش، جدول مسیر را به‌صورت پویا می‌سازد.
- official ↔ view-engine: تم از `ViewEngine` و بلوک‌های cms رندر می‌گیرد.

### فاز ۵ — محتوای نمایشی و پروفایل

- seed دادهٔ نمایشی (نوشته‌ها/برگه‌ها/رسانه‌ها).
- endpoint‌های عمومی (`/`, `/posts/{slug}`, `/admin`).
- پروفایل‌های `shared`/`full` در `config/profile.json`.
- تم official روی خروجی واقعی.

---

## ۴. اولویت‌ها و وابستگی‌ها

- **بلافصل:** فاز ۲ (هویت ۴ واحد app) — چون کلاس‌های stub هستند و کاربر قابلیت واقعی نمی‌بیند.
- **میان‌مدت:** فاز ۳ (مهاجرت موتورها) — مکانیکی اما حجم‌دار؛ هر گام مستقل و قابل‌کامیت.
- **بلندمدت:** فاز ۴ و ۵ — وابسته به تکمیل فاز ۲ و ۳.
- ترتیب پیشنهادی فاز ۲: `blog` (وابسته به cms آماده) ← `router` ← `payment` ← `official`.

---

## ۵. معیار پذیرش کلی

- `bin/test.php`: ALL GREEN (افزایش تست‌ها با هر هویت جدید).
- `bin/gate.php`: ۰ نقص ساختاری، PENDING رو به کاهش.
- دروازهٔ CI (`static_analyzer`, `deprecation`): صفر.
- هر کامیت مستقل، قابل‌پوش به `origin/main`، با پیام فارسی و آزمون‌های سبز.
