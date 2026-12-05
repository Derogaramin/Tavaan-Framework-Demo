# Tavaan-Framework — پیاده‌سازی نقشهٔ راه اتمیک (۱۲ گام کامل)

پیاده‌سازی مرجع **نقشهٔ راه اتمیک Tavaan** (۱۲ گام، ۱۶۶ قدم اتمیک) بر اساس مستندات رسمی
[Tavaan-Docs](https://github.com/Derogaramin/Tavaan-Docs) (بخش `15-نقشه-راه-اتمیک`).

- **PHP 8.4** · **بدون وابستگی خارجی** (بدون Composer — بارگذار بومی) · **فارسی‌محور** (پیام‌ها دوزبانه، فارسی اول)
- **وضعیت دروازهٔ تست:** همه سبز — ۴۵۳/۴۵۳ تست، ۱۶۵۸ سنجش (`php bin/test.php`) · ۱۱۷ واحد مهاجرت‌شده، ۰ نقص (`php bin/gate.php`)
- **کاتالوگ:** ۱۲۴ موتور (DOC-ENG-001..124) + ۷ هماهنگ‌کننده + ۳ سرویس + ۶ قالب‌نوع — پوشش کامل.
- **گسترش نشست جاری:** ۱۱۲ موتور مهاجرت‌شده به ساختار چندفایلی (همهٔ موتورها نهایی شدند) + ۵ واحد app هویت‌یافته + سیستم مسیریابی (`RouteRegistrar` با ۶ مسیر) + لایهٔ ویو (`ViewRenderer` + ۷ قالب) + کنترلر فرانت/router `public/index.php` (سرور توکار) + مسیر `/routes` برای دسترسی همهٔ مسیرها از رابط گرافیکی + یکپارچه‌سازی افقی.

## اجرای سریع با سرور توکار PHP

```bash
php -S localhost:8000 -t public public/index.php
# یا راحت‌تر:
bash bin/serve.sh
```

سپس در مرورگر: <http://localhost:8000/>. مسیرهای فعال:

| مسیر | توضیح |
| --- | --- |
| `/` | صفحهٔ خانه |
| `/posts` | فهرست نوشته‌ها |
| `/posts/{slug}` | جزئیات یک نوشته |
| `/about` | دربارهٔ تاوان |
| `/admin` | پنل اجزای ششگانه (۶ نوع جزء + موتورها) |
| `/routes` | فهرست همهٔ مسیرهای ثبت‌شده با پیوند زنده |
| `/health` | endpoint سلامت JSON |

> نکته: سرور توکار PHP برای مسیریابی همهٔ مسیرها به router-script نیاز دارد (`public/index.php` به‌عنوان آرگومان سوم). بدون آن تنها `/` سرو می‌شود.

- **مجوز:** تفکیک استاندارد — مستندات CC BY-SA 4.0 / کد MIT ([LICENSES.md](LICENSES.md)).
- **نسخه:** ۱.۰.۰ — اکوسیستم کامل و منتشر شد. مستندات: [نصب](docs/INSTALL.md) · [استفاده](docs/USAGE.md) · [گزارش](docs/REPORT.md) · [پیشرفت نشست](docs/SESSION-PROGRESS.md) · [مقایسه و همسوسازی با مستندات](docs/COMPARISON-MY-REPORT.md)

## تحویل‌شدنی‌های گام ۱ و معیار انجام قطعی (DoD)

| # | معیار DoD سند | تحویل‌شدنی در این مخزن |
|---|---|---|
| ۱ | ریشهٔ TavaanException و سلسله‌مراتب استثنا تعریف و تست شده | `src/Exception/TavaanException.php` + ۳۷ دستهٔ سطح‌بالا + ۵ برگهٔ Manifest؛ تست: `tests/TavaanExceptionTest.php` |
| ۲ | قراردادهای پایهٔ شش‌گانه پیاده و نوع‌دهی‌شده | `src/Contracts/` — LifecycleContract، Type0101..0106، EngineContract، نام‌های معنایی، CoordinatorContract، Manifest؛ تست: `tests/ContractsTest.php` |
| ۳ | طرح‌وارهٔ مانیفست ماشین‌خوان اعتبارسنجی می‌شود | `src/Manifest/Check.php` (۹ کد خطای جدول سند + چرخه‌یاب) و `src/Manifest/Reader.php` (خوانندهٔ مرکزی با کش)؛ تست: `tests/ManifestCheckTest.php` |
| ۴ | version.json و استراتژی نسخه‌گذاری ثبت شده | `version.json` (SemVer)؛ تست: `tests/VersionTest.php` |
| ۵ | ADR-001 و ADR-002 ثبت و قابل ارجاع | ثبت‌شده در مخزن مستندات (`tavaan/18-adr`) و ارجاع‌شده در `version.json` |

## ساختار

```
Tavaan-Framework/
├── version.json            نسخه‌گذاری SemVer + وضعیت نقشهٔ راه + ارجاع ADR
├── bootstrap.php           بارگذار خودکار بومی (بدون Composer)
├── bin/test.php            دروازهٔ تست بومی (کد خروج ۰ = سبز)
├── src/
│   ├── Contracts/          قراردادهای پایه (۶ قالب نوع + Coordinator + Manifest)
│   ├── Exception/          ریشهٔ TavaanException + ۳۷ دسته + برگه‌های Manifest
│   └── Manifest/           Check (اعتبارسنج شما) + Reader (خوانندهٔ مرکزی)
└── tests/                  تست‌رنر بومی + ۴ مجموعهٔ تست
```

## طراحی استثناها (طبق تاکسونومی بخش ۰۹)

- هر استثنا از `TavaanException` ارث می‌برد؛ کد عددی یکتا در بازهٔ دسته (مثلاً Manifest = 6000–6999).
- هر دسته `MESSAGE_ID` یکتا و پیام پیش‌فرض دوزبانه (فارسی — English) دارد.
- برگه‌ها `final`؛ دسته‌های سطح‌بالا قابل‌گسترش (موارد پایه).
- کارخانهٔ `raise()` جایگزین استثنای عمومی PHP؛ هیچ silent failure مجاز نیست.
- `MigrationException` فرزند `DatabaseException` (در گام ۴ — Persistence — افزوده می‌شود).

## اعتبارسنج مانیفست (عیناً مطابق جدول سند)

| فیلد | الزام | کد خطا |
|---|---|---|
| id | غیرخالی | `MANIFEST_ID_INVALID` |
| contract | رشتهٔ غیرخالی | `MANIFEST_CONTRACT_INVALID` |
| profile | آرایهٔ غیرخالی از [shared, full] | `MANIFEST_PROFILE_INVALID` |
| survival | عضو [vital, non-vital] | `MANIFEST_SURVIVAL_INVALID` |
| depends_on | آرایهٔ شناسه‌های معتبر | `MANIFEST_DEPS_INVALID` |
| depends_on | بدون چرخه | `MANIFEST_DEPS_CYCLE` |
| swappable | بولی | `MANIFEST_SWAPPABLE_INVALID` |
| min_implementations | صحیح ≥ ۱ | `MANIFEST_MIN_IMPL_INVALID` |
| layer | صحیح ≥ ۰ | `MANIFEST_LAYER_INVALID` |

مانیفست مرجع تست: `engine.errorhandler` (سند رسمی `001-errorhandler/17-machine-readable.md`).

## گام ۲ — Kernel (هسته) — کامل شد

نگاشت سند `گام-02.md`: موتورهای 1، 2، 3، 4، 5، 52، 53، 54، 55، 59، 60، 119 + تست یکپارچه.

| موتور | id رسمی | تحویل |
|---|---|---|
| 1 ErrorHandler | `engine.errorhandler` | ترجمهٔ خطای خام PHP به `Runtime\PhpError`؛ بدون silent failure |
| 2 Autoloader | `engine.autoloader` | PSR-4 بومی + classmap، بدون Composer؛ `ClassNotFound` نوع‌دار |
| 3 Environment | `engine.environment` | دسترسی نوع‌دار (get/getBool/getInt/required) + `appEnv` |
| 4 Config | `engine.config` | کلید نقطه‌دار، گروه، required، freeze |
| 5 Container | `engine.container` | bind/unbind/instance/replace متقارن، singleton، خود-سیم‌کشی، تشخیص چرخه |
| 52/53/54/55/59/60/119 | `engine.string|array|number|date|math|json|clock` | منطق تک‌وظیفه؛ Clock قابل‌قفل برای تست قطعی |

- **۱۲ مانیفست رسمی** در `manifests/` با مقادیر بسط‌یافتهٔ مستندات + سنجش هم‌خوانی کد/دیسک در تست.
- **`Tavaan\Kernel\Boot`**: اعتبارسنجی شما → تشخیص چرخه → مرتب‌سازی توپولوژیک `depends_on`
  (تساوی‌شکنی layer/phase/number — قاعدهٔ فاز ADR-002) → register→boot → خاموشی معکوس با بازگشت مهارشده.
- **دروازهٔ تست گام ۲: ۴۶/۴۶ سبز (۴۲۶ سنجش)**.

## اجرا

```bash
php bin/test.php     # دروازهٔ تست — ALL GREEN = خروج ۰
```

## گام‌های ۳ تا ۶ — کامل شد

| گام | موتورها | شواهد |
|---|---|---|
| ۳ — IO | File امن (PathTraversal)، Stream، Http Client، Process، Archive، Image، Upload، Cookie، Slug، URL، UUID، ULID (+ Request/Response به‌عنوان وابستگی کوکی) | ۵۷/۵۷ سبز |
| ۴ — Persistence/ORM | Database (SQLite واقعی)، Query Builder، Schema Builder، Transaction، Migration، Repository، Seeder، Connection Pool + OrmCore، Hydrator، IdentityMap، UnitOfWork، RelationshipManager، LazyProxy، SoftDelete، Timestampable، Collection، Pagination، DTO، EntityFactory | ۶۸/۶۸ سبز |
| ۵ — Security | Encryption (AES-256-GCM)، Hashing، Password، Secret، Session + File Driver، CSRF، Auth، RBAC، Rate Limit، Captcha، Honeypot، Audit، Security Monitor + Cache (وابستگی؛ تکمیل در گام ۸) + هماهنگ‌کنندهٔ Role-Level | دروازهٔ CI امنیتی سبز |
| ۶ — Observability | Logger، Metrics، Tracer، Audit Trail (زنجیرهٔ هش ضد دستکاری) | ۸۳/۸۳ سبز |

| ۷ — Presentation/Validation | Middleware (خط لوله)، Router (+پارامتر)، URL Generator، View، Theme (ارث‌بری)، Asset (نسخه‌دار)، View Composer، Form Builder (escape)، Flash Messages، Template Compiler، Template Helper، Validator (۸ قاعده)، Error Bag، Localization، Translation (+ Request/Response از گام ۳) | ۹۰/۹۰ سبز |

**مجموع تا پایان گام ۷: ~۶۷ موتور، ۹۰ تست سبز (۷۷۱ سنجش)، ۸۱+ مانیفست رسمی اعتبارسنجی‌شده.**

## گام ۸ — Cache، Queue، Event — کامل شد

| موتور | id رسمی | تحویل |
|---|---|---|
| ۶۳-۶۶ Cache درایورها | `engine.cache.file/apcu/redis/memory` | File/APCu/Redis/Memory با `CacheDriverContract` و زنجیرهٔ Memory→File fallback |
| ۶۷ Queue | `engine.queue` | push/pop/ack/retry با تأخیر و maxAttempts |
| ۶۸ Worker | `engine.worker` | retry با backoff نمایی ADR-020 (۰.۱/۰.۴/۱.۶ + jitter) و dead-letter |
| ۶۹ Scheduler / ۷۰ Outbox | `engine.scheduler/outbox` | زمان‌بندی دوره‌ای + صندوق خروجی at-least-once |
| ۷۱-۷۳ Event Bus/Dispatcher/Store | `engine.event-bus/dispatcher/store` | ترتیب شنوندگان + idempotency + ثبت پایدار only-append |
| ۴۷ Event Coordinator | `coordinator.event` | هماهنگی رویداد (Layer 3، phase 920) |

- **دروازهٔ تست گام ۸: ۱۰۹/۱۰۹ سبز (۸۳۴ سنجش)** — همهٔ ۴ DoD سبز (چنددرایوره+fallback، retry، Event Bus با ترتیب+idempotency).

## گام ۹ — Persian-First — کامل شد

| موتور | تحویل |
|---|---|
| ۷۷ Persian Date | تقویم جلالی (الگوریتم jdf) + کبیسهٔ ۳۳ساله + تبدیل دوطرفه |
| ۷۸/۷۹ Persian Number/String | ارقام فارسی↔انگلیسی، قالب货币، آشکارسازی/جهت/نرمال‌سازی |
| ۸۰ Persian Validation | کدملی (چک‌سام)، شبا (mod 97)، موبایل، کدپستی |
| ۸۱/۸۲/۸۳ Persian Payment/SMS/Post | درایورهای ایرانی (زرین‌پال/سامان، کاوه‌نگار/فراپیامک، پست ایران) |
| ۸۴ Persian Address | قالب‌بندی + اعتبارسنجی کدپستی |

- **دروازهٔ تست گام ۹: ۱۱۸/۱۱۸ سبز (۸۷۶ سنجش).**

## گام ۱۰ — Orchestration — کامل شد

| مؤلفه | تحویل |
|---|---|
| ۴۵/۴۸/۴۹/۵۰/۵۱ Coordinators | معماری (قاعدهٔ لایه با تحمل ±۱)، سرویس، مانیفست (اعتبارسنجی کامل + چرخه)، منابع (سقف حافظه)، Runtime (تأیید بوت + حالت بقا) |
| ۷۴/۷۵/۷۶ Server Port/Preload/CLI | پورت سرور توسعه، فهرست preload، خط فرمان |
| ۱۲۳ Integration & Webhook | امضا/راستی‌آزمایی HMAC |

- **تغییر بنیادین:** `Boot.boot` هماهنگ‌کننده‌ها را پس از بوت کامل همهٔ موتورها اجرا می‌کند (تعویق `coordinate`).
- **دروازهٔ تست گام ۱۰: ۱۲۹/۱۲۹ سبز (۸۹۵ سنجش).**

## گام ۱۱ — Testing و Code Quality — کامل شد

| موتور | تحویل |
|---|---|
| ۸۵/۸۶/۸۷/۸۸ Test Runner/Assertion/Mock/Fixture | ابزار تست بومی بدون PHPUnit |
| ۸۹/۹۰ Static Analyzer/Code Style | تحلیل eval/exit/var_dump/unserialize + سبک طول/tab |
| ۹۱ Deprecation Guard | رد mysql_*/create_function/ereg/each |
| ۹۲/۹۳/۹۴ Debug/Profiler/Event Emitter | ابزار توسعه (full-only) |
| ۹۷/۹۸ Domain Event/Value Object | رخداد دامنه + شیء مقدار تغییرناپذیر |
| ۱۲۴ Deployment & CI/CD | دروازهٔ استقرار با قدم‌های قابل‌اجرا |

- **دروازهٔ تست گام ۱۱: ۱۴۳/۱۴۳ سبز (۹۲۹ سنجش).**

**مجموع تا پایان گام ۱۱: ~۹۸ موتور + ۷ هماهنگ‌کننده، ۱۴۳ تست سبز (۹۲۹ سنجش)، ۱۰۶+ مانیفست رسمی.**

## گام ۱۲ — Ecosystem — کامل شد

| تحویل‌شدنی | تحویل |
|---|---|
| میزبان CLI | `bin/tavaan.php` (version/engines/gate/help) با موتور CLI ۷۶ |
| میزبان سرور توسعه | `bin/server.php` با موتور Server Port ۷۴ |
| Tavaan-Store | `src/Ecosystem/Store.php` + ماژول‌های Blog/Shop نمونه |
| تم رسمی | `src/Ecosystem/Themes/OfficialTheme.php` |
| دروازهٔ CI بومی | StaticAnalyzer=۰ + Deprecation=۰ روی ۲۳۶ فایل `src/` |
| مستندات | `docs/INSTALL.md` · `docs/USAGE.md` · `docs/REPORT.md` · `CHANGELOG.md` · `composer.json` |

- **دروازهٔ تست گام ۱۲: ۱۵۳/۱۵۳ سبز (۹۵۷ سنجش).**

## نقشهٔ راه اتمیک — کامل شد

همهٔ ۱۲ گام (۱۶۶ قدم اتمیک) سبز بسته شدند. نسخهٔ توزیع **۱.۰.۰** آمادهٔ انتشار در Tavaan-Store است. برای ادامهٔ توسعهٔ ماژول‌ها/تم‌ها و سرویس‌ها، [گزارش پیاده‌سازی](docs/REPORT.md) را ببینید.

---

*مستندات مرجع: Tavaan-Docs نسخهٔ ۱.۰ · بنیان‌گذار: Amin Derogar (Derogaramin) · مقصد رسمی: TavaanOfficial*
