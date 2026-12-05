# نقشهٔ راه مهاجرت به معماری جدید (چندفایلی + استقلال واحد)

**مبنا:** سند «ساختار جدید.md» (Architecture Specification v1.0) · **تاریخ شروع:** ۱۴۰۴/۰۹/۱۴ (۲۰۲۶-۱۲-۰۵) · **مخزن:** `Tavaan-Framework-Demo`

این نقشهٔ راه مهاجرت ساختاری پروژه از حالت **تک‌فایلی متمرکز** به **چندفایلی مستقل** (هر جزء پوشهٔ خودبا `engine.json`/`init.php`/`contracts/`/`src/`/`exceptions/`/`config/`/`tests/`/`docs/`) را تعریف می‌کند. پس از تکمیل هر گام، وضعیت آن در این جدول به‌روز و کامیت/پوش می‌شود.

## اصول مهاجرت

- **سبزبماندن:** پس از هر گام، دروازهٔ تست (`php bin/test.php`) باید خروج ۰ بدهد. هیچ گامی با تست قرمز بسته نمی‌شود.
- **مهاجرت افزودنی:** ساختار جدید در کنار ساختار قدیم تا حد امکان هم‌زیست می‌کند تا ۱۵۹ تست سبز فعلی حفظ شود.
- ** Shim سازگاری عقب‌رو (BC):** قراردادها از `Tavaan\Contracts\` به `Tavaan\Core\Contracts\` منتقل می‌شوند با shim `class_alias`، تا ۱۵۲ فایل ارجاع‌دهنده بدون تغییر کار کنند.
- **کیفیت > سرعت:** هر واحد چندفایلی حداقل‌ها را رعایت می‌کند (موتور ≥۳ فایل، ماژول ≥۵ فایل، هر فایل ≤۲۰۰ خط منطقی، یک موجودیت در هر فایل).
- **ابزارسازی:** CLI `tavaan make:` و اسکریپت مهاجرت، مهاجرت انبوه را مکانیکی و تکرارپذیر می‌کنند.

## جدول گام‌ها

| گام | اقدام | وضعیت | کامیت |
|---|---|---|---|
| **۰** | `src/Core/` با شش قرارداد پایه + `contracts.lock.json` + `ContractResolver` + `ContractMismatchException` + `MissingDependencyException` (با BC shim) | ✅ انجام شد | step0 |
| **۱** | بازآرایی موتورها به چندفایلی؛ انتقال به `src/Engines/<name>/`؛ تغییر نام `manifest.json`→`engine.json` هم‌محل | ✅ ۲ موتور مهاجرت‌شده (errorhandler، uuid) + الگو | step1-3 |
| **۲** | انتقال قراردادهای اختصاصی به `contracts/` هر موتور؛ انتقال تست‌های اختصاصی به `tests/` هر موتور | ✅ الگوی کانونی (errorhandler) | step1-3 |
| **۳** | افزودن `init.php` پنج‌مرحله‌ای به هر موتور + `standalone.init` در `engine.json` | ✅ الگوی کانونی (errorhandler) + StandaloneInitTest | step1-3 |
| **۴** | استخراج پلاگین‌ها به `app/Plugins/<name>/` چندفایلی | ✅ کانونی (router-attribute-scanner) | step4-8 |
| **۵** | انتقال ماژول‌ها به `app/Modules/<name>/` با حداقل ۵ فایل | ✅ کانونی (blog، Domain+Application) | step4-8 |
| **۶** | استخراج سرویس‌ها به `app/Services/<name>/` چندفایلی | ✅ کانونی (payment-gateway) | step4-8 |
| **۷** | انتقال تم‌ها به `app/Themes/<name>/` با `resources/` | ⚠️ کانونی پایه (official، بدون resources/) | step4-8 |
| **۸** | ساخت کیت‌ها در `app/Kits/<name>/` چندفایلی | ✅ کانونی (cms-kit) | step4-8 |
| **۹** | تغییر نام `manifest.json` ریشه به `app.json` + `contracts_lock` | ✅ انجام شد (app.json + contracts.lock.json) | step9-10 |
| **۱۰** | پاکسازی `tests/` ریشه → فقط Integration/Acceptance + `StandaloneInitTest.php` | ⚠️ جزئی (Integration/ + Acceptance/ + Fixtures/ + bootstrap.php افزوده؛ سوئیت‌های ریشه به‌عنوان integration نگه‌داری شدند) | step9-10 |
| **۱۱** | افزودن Enforcement (بخش ۱۶: ۱۷ بررسی) به `bin/gate.php` | ✅ انجام شد (پویشگر انطباق واحدهای مهاجرت‌شده) | step11 |
| **۱۲** | CLI سازنده: `tavaan make:engine\|plugin\|module\|service\|theme\|kit` | ✅ انجام شد (Scaffolder + make: دستورات) | step12 |
| **۱۳** | مستندات: `CONTRACT-VERSIONING`، `MULTI-FILE-PRINCIPLE`، `STANDALONE-USAGE`، `ARCHITECTURE`، `*-AUTHORING` | ✅ انجام شد (۵ سند) | step13 |

## دامنه و واقع‌بینی

مخزن ۱۲۴ موتور + ۲۴۴ فایل PHP دارد. مهاجرت انبوه همهٔ موتورها به چندفایلیِ عمیق (Options/Factory/Enums/ValueObjects/Traits) نیازمند طراحی هر موتور است؛ اما **ساختار حداقل‌سازگار** (engine.json + init.php + contracts/XContract.php + src/XEngine.php + exceptions/XException.php + config/defaults.php + tests/InitTest.php + docs/README.md) مکانیکی و با اسکریپت/CLI تکرارپذیر است.

**راهبرد این مهاجرت:**
1. **بنیان + الگوی کانونی + ابزار + دروازه + مستندات** در این نشست کامل و سبز تحویل می‌شود.
2. **الگوی کانونی** برای هر ۶ نوع جزء (یک موتور، یک پلاگین، یک ماژول، یک سرویس، یک تم، یک کیت) به‌طور کامل چندفایلی پیاده می‌شود تا مرجع طلایی باشد.
3. **مهاجرت انبوه** باقی‌ماندهٔ موتورها با `tavaan make:engine` + اسکریپت مهاجرت + دروازهٔ ساختاری مکانیکی می‌شود؛ وضعیت آن در همین جدول ردیابی می‌شود.

## دروازهٔ نهایی هر گام

```
php bin/test.php        # خروج ۰ = سبز
php bin/tavaan.php gate # static_analyzer=0, deprecation=0
```
