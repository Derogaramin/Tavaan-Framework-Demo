# Tavaan-Framework — پیاده‌سازی گام ۱ (Foundation)

پیاده‌سازی مرجع **گام ۱ نقشهٔ راه اتمیک Tavaan** بر اساس مستندات رسمی
[Tavaan-Docs](https://github.com/Derogaramin/Tavaan-Docs) (بخش `15-نقشه-راه-اتمیک/گام-01.md`).

- **PHP 8.4** · **بدون وابستگی خارجی** (بدون Composer — بارگذار بومی) · **فارسی‌محور** (پیام‌ها دوزبانه، فارسی اول)
- **وضعیت دروازهٔ تست:** همه سبز — ۲۷/۲۷ تست، ۱۷۳ سنجش (`php bin/test.php`)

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

## اجرا

```bash
php bin/test.php     # دروازهٔ تست — ALL GREEN = خروج ۰
```

## گام بعدی (طبق نقشهٔ راه — ترتیب اجباری)

گام ۲ — Kernel (هسته): ۱۵ قدم اتمیک شامل موتورهای 001-errorhandler، 002-autoloader،
003-environment، 004-config، 005-container و بقیهٔ هسته، بر پایهٔ قراردادها و مانیفست همین گام.

---

*مستندات مرجع: Tavaan-Docs نسخهٔ ۱.۰ · بنیان‌گذار: Amin Derogar (Derogaramin) · مقصد رسمی: TavaanOfficial*
