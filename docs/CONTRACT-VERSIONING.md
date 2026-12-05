# نسخه‌بندی قراردادها — Contract Versioning

**مرجع:** سند «ساختار جدید.md»، بخش ۶ · **نسخهٔ سند:** ۱.۰ · **تاریخ:** ۱۴۰۴/۰۹/۱۴ (۲۰۲۶-۱۲-۰۵)

این سند مکانیزم نسخه‌بندی قراردادها در Tavaan را شرح می‌دهد: قراردادهای پایه نسخه‌بندی‌شده و قفل‌شده در ریشه، قراردادهای اختصاصی درون هر واحد، و Shim سازگاری عقب‌رو برای ارجاعات قدیمی. هدف، تضمین این است که یک جزء تنها زمانی بوت شود که نسخهٔ قرارداد اعلامی‌اش با نسخهٔ قفل‌شدهٔ فریمورک سازگار باشد.

## ۱. قراردادهای پایه (نسخه‌بندی‌شده)

قراردادهای پایه در `src/Core/Contracts/` با فضای‌نام `Tavaan\Core\Contracts\` قرار دارند و شامل این قراردادها هستند: `EngineContract`، `ModuleContract`، `PluginContract`، `ServiceContract`، `ThemeContract`، `KitContract`، `LifecycleContract`، `CoordinatorContract`، و `Manifest`. هر یک تک‌وظیفه است؛ مثلاً `EngineContract extends Type0101LifecycleContract` تنها `manifest(): Manifest` را اضافه می‌کند و متدهای چرخهٔ عمر (`register/boot/shutdown/state/isHealthy`) را از قرارداد چرخهٔ عمر به ارث می‌برد.

برای نگه‌داری تاریخچهٔ نسخه‌ها، دو زیرپوشهٔ آینده‌نگر در `src/Core/Contracts/` تعبیه شده‌اند (بخش ۶.۱ مشخصات): `V1/` برای سازگاری عقب‌رو و `V2/` به‌عنوان آینهٔ نسخهٔ فعلی. همچنین `Type/` شامل `Type0101..Type0106` برای انواع قرارداد چرخهٔ عمر است.

## ۲. قواعد SemVer

تغییرات قراردادهای پایه از SemVer پیروی می‌کنند:

- افزودن متد جدید (non-breaking) → افزایش **Minor**.
- تغییر امضای اجباری یا حذف متد (breaking) → افزایش **Major** و انتقال به نسخهٔ جدید در `V1 → V2`.
- رفع باگ یا بازنویسی داخلی بدون تغییر امضا → افزایش **Patch**.

## ۳. `contracts.lock.json`

نسخهٔ فعلی هر قرارداد پایه در `contracts.lock.json` ریشهٔ پروژه قفل می‌شود تا بوت همواره روی یک نسخهٔ معین و معتبر انجام شود. محتوای فعلی این فایل در مخزن:

```json
{
  "contracts": {
    "Tavaan\\Core\\Contracts\\EngineContract": "2.0.0",
    "Tavaan\\Core\\Contracts\\ModuleContract": "1.0.0",
    "Tavaan\\Core\\Contracts\\PluginContract": "1.0.0",
    "Tavaan\\Core\\Contracts\\ServiceContract": "1.0.0",
    "Tavaan\\Core\\Contracts\\ThemeContract": "1.0.0",
    "Tavaan\\Core\\Contracts\\KitContract": "1.0.0",
    "Tavaan\\Core\\Contracts\\LifecycleContract": "1.0.0",
    "Tavaan\\Core\\Contracts\\CoordinatorContract": "1.0.0",
    "Tavaan\\Core\\Contracts\\Manifest": "1.0.0"
  },
  "updated_at": "2026-12-05"
}
```

`EngineContract` روی `2.0.0` قفل است چون یک تغییر Major داشته است؛ سایر قراردادها روی `1.0.0` هستند.

## ۴. `ContractResolver` در بوت

کلاس `Tavaan\Core\Kernel\ContractResolver` (در `src/Core/Kernel/ContractResolver.php`) نسخهٔ اعلامی هر جزء (فیلد `contract_version` در مانیفست) را با نسخهٔ قفل‌شده تطبیق می‌دهد. روش کار:

- سازنده `lockPath` می‌گیرد و درایهٔ `contracts` را می‌خواند.
- `lockedVersion(string $contractFqcn): ?string` نسخهٔ قفل را برمی‌گرداند.
- `assert(string $contractFqcn, string $declared): void` تطبیق را انجام می‌دهد و در ناسازگاری `ContractMismatchException` پرتاب می‌کند.

الگوریتم تطبیق: اگر `declared` با `locked` برابر بود → سازگار؛ اگر با `^` شروع شود (مثل `^2.0`)، نسخهٔ قفل باید در بازهٔ `>= {$major}.0.0` و `< {$major+1}.0.0` باشد؛ در غیر این صورت تطبیق دقیق با `version_compare`. اگر قرارداد در قفل نباشد، اعمال نمی‌شود و عبور می‌کند.

## ۵. `ContractMismatchException`

این استثنا در فضای‌نام `Tavaan\Core\Exception\` (مسیر `src/Core/Exception/ContractMismatchException.php`) تعریف شده و از `Tavaan\Exception\TavaanException` ارث می‌برد. سازندهٔ آن سه آرگومان می‌گیرد: `contract` (FQCN)، `expected` (نسخهٔ قفل) و `actual` (نسخهٔ اعلامی). پیام به‌صورت دوزبانه تولید می‌شود: «`<FQCN>: انتظار <expected>، واقعیت <actual> — expected …, got …`». کد یکتای استثنا `9102` و شناسهٔ پیام `ERR_CONTRACT_MISMATCH` است. این تنها مکانیزم متمرکز برای گزارش ناسازگاری نسخه در بوت است.

## ۶. قراردادهای اختصاصی هر واحد

هر جزء قراردادهای اختصاصی خود را در پوشهٔ `contracts/` همان واحد نگه می‌دارد — نه در `src/Core/Contracts/`. این قراردادها با فیلد `custom_contracts` در مانیفست همان واحد نسخه‌بندی می‌شوند (بخش ۶.۲). مثلاً موتور کانونی `errorhandler` در `engine.json` خود دارد:

```json
"custom_contracts": { "ErrorHandlerOptionsContract": "1.0.0" }
```

و فایل `contracts/ErrorHandlerOptionsContract.php` (فضای‌نام `Tavaan\Engines\ErrorHandler`) تنها متد `convertErrors(): bool` را اعلام می‌کند. این قرارداد کاملاً محلی است و در `contracts.lock.json` ظاهر نمی‌شود؛ قفل فقط قراردادهای پایهٔ فریمورک را پوشش می‌دهد.

## ۷. Shim سازگاری عقب‌رو (BC)

برای حفظ ۱۵۲ فایل ارجاع‌دهنده به فضای‌نام قدیمی `Tavaan\Contracts\`، یک Shim `class_alias` در `src/Contracts/` نگه‌داری می‌شود. هر فایل شیم (مثل `src/Contracts/EngineContract.php`) تنها کار زیر را انجام می‌دهد:

```php
require_once __DIR__ . '/../Core/Contracts/EngineContract.php';
if (!interface_exists('Tavaan\Contracts\EngineContract', false)) {
    class_alias('Tavaan\Core\Contracts\EngineContract', 'Tavaan\Contracts\EngineContract');
}
```

بررسی وجود با آرگومان `autoload=false` از بازفراخوانی بازگشتی بارگذار جلوگیری می‌کند. به این ترتیب کد قدیمی بدون تغییر کار می‌کند و قراردادهای کانونی فقط در یک مکان (`src/Core/Contracts/`) تعریف می‌شوند. پس از مهاجرت کامل ارجاعات، این شیم حذف خواهد شد.

## ۸. اعمال در دروازه و تست

دروازهٔ ساختاری `bin/gate.php` وجود `contracts.lock.json` در ریشه را بررسی می‌کند. هر واحد باید یک تست حداقل داشته باشد که انطباق با `contracts.lock.json` را تأیید کند (الگوی کانونی `tests/VersionCompatTest.php` در موتور errorhandler). ترکیب قفل، `ContractResolver` و `ContractMismatchException` تضمین می‌کند که هیچ جزئی با قرارداد ناسازگار در پشتهٔ فعال وارد نشود.
