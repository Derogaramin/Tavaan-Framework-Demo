# استفادهٔ مستقل هر واحد — Standalone Usage

**مرجع:** سند «ساختار جدید.md»، بخش‌های ۱۰.۹ و ۱۰.۱۰ · **نسخهٔ سند:** ۱.۰ · **تاریخ:** ۱۴۰۴/۰۹/۱۴ (۲۰۲۶-۱۲-۰۵)

این سند چگونگی استفادهٔ مستقل یک جزء Tavaan (بیرون از فریمورک) را شرح می‌دهد. هر جزء یک نقطهٔ ورود مستقل `init.php` در ریشهٔ خود دارد که با یک `require` ساده، یک نمونهٔ آماده برمی‌گرداند. درون فریمورک همان فایل بی‌اثر است. این دوگانگی با قرارداد پنج‌مرحله‌ای `init.php` تضمین می‌شود.

## ۱. الگوی پایهٔ استفادهٔ مستقل

برای استفاده از یک جزء به‌صورت مستقل، کافی است `init.php` آن را `require` کرد. خروجی یک نمونهٔ آماده از کلاس اصلی جزء است:

```php
// موتور مستقل
$errorHandler = require '/path/to/src/Engines/errorhandler/init.php';
$errorHandler->register();
$errorHandler->boot();
// اکنون خطاهای خام PHP به TavaanException ترجمه می‌شوند.
$errorHandler->shutdown();
```

این الگو برای همهٔ شش جزء یکسان است: پلاگین، ماژول، سرویس، تم و کیت نیز با `require init.php` نمونهٔ آماده برمی‌گردانند (بخش ۱۰.۹.۶). هیچ `bootstrap.php` یا Kernel لازم نیست.

## ۲. تضمین بی‌اثری درون فریمورک

تضمین بی‌اثری `init.php` درون فریمورک سه لایه دارد (بخش ۱۰.۱۰.۱):

- **ساختاری:** `Kernel/Boot.php` فقط `src/` هر واحد را از طریق بارگذار خودکار بارگذاری می‌کند؛ هرگز `init.php` را `require` نمی‌کند.
- **دفاعی:** `bootstrap.php` در ابتدای اجرا ثابت `TAVAAN_KERNEL_ACTIVE = true` را تعریف می‌کند؛ هر `init.php` این ثابت را در مرحلهٔ ۱ بررسی می‌کند و در صورت `true` بودن `return null` می‌دهد.
- **تستی:** `tests/Integration/StandaloneInitTest.php` با تعریف `TAVAAN_KERNEL_ACTIVE = true`، `require` هر `init.php` را اجرا و بازگشت `null` و نبود عارضه را تأیید می‌کند. تست اختصاصی هر واحد (`tests/InitTest.php`) همین رفتار را درون واحد بررسی می‌کند.

## ۳. قرارداد پنج‌مرحله‌ای `init.php`

هر `init.php` باید دقیقاً این پنج مرحله را به‌ترتیب اجرا کند (بخش ۱۰.۹.۲):

| مرحله | اقدام | خروجی |
|---|---|---|
| **۱** | Framework Context Guard — بررسی `TAVAAN_KERNEL_ACTIVE` | اگر `true` → `return null` |
| **۲** | ثبت Autoloader اختصاصی جزء با `spl_autoload_register` | ثبت در صف autoload |
| **۳** | حل قراردادهای پایه از مسیرهای کاندید | ثبت autoloader قراردادها یا استثنا |
| **۴** | بررسی وابستگی‌های مانیفست | لیست کامل وابستگی‌های غایب در استثنا |
| **۵** | ساخت و بازگشت نمونهٔ آماده | `return <instance>` |

## ۴. حل قراردادهای پایه از مسیرهای کاندید (مرحلهٔ ۳)

`init.php` ابتدا بررسی می‌کند که قرارداد پایه از قبل بارگذاری نشده باشد؛ اگر بله، عبور می‌کند. در غیر این صورت، به‌ترتیب این مسیرهای کاندید را امتحان می‌کند و اولین مسیر موجود را برای ثبت یک autoloader محلی قراردادها برمی‌گزیند (بخش ۱۰.۱۰.۲):

| اولویت | مسیر | زمینه |
|---|---|---|
| ۱ | `__DIR__/../../../Core/Contracts` | درون فریمورک Tavaan |
| ۲ | `getcwd()/src/Core/Contracts` | پروژهٔ میزبان Tavaan |
| ۳ | `__DIR__/contracts/base` | نسخهٔ همراه جزء (fallback اختیاری) |

اگر هیچ مسیری موجود نباشد، استثنا با پیام روشن پرتاب می‌شود: «base contract … not found in any candidate path». این مکانیزم امکان استفادهٔ مستقل را بدون نیاز به چیدمان کامل فریمورک فراهم می‌کند.

## ۵. اعلام وابستگی‌های غایب (مرحلهٔ ۴)

`init.php` در حالت مستقل، **همهٔ** فیلدهای وابستگی مانیفست خودش را جمع می‌کند (`depends_on`، `uses_engines`، `uses_plugins`، `uses_modules`، `uses_services`، `includes_*` و `extends`) و وجود هر یک را بررسی می‌کند. اگر یک یا چند وابستگی غایب باشد، **همهٔ** آن‌ها در یک استثنا با لیست کامل گزارش می‌شوند (بخش ۱۰.۱۰.۳):

```
engine.X: missing dependencies → engine.database, engine.repository
```

نوع کانونی استثنا `Tavaan\Core\Exception\MissingDependencyException` است (در `src/Core/Exception/MissingDependencyException.php`) که خاصیت `public readonly array $missing` را نگه می‌دارد و از `Tavaan\Exception\TavaanException` ارث می‌برد (کد ۹۱۰۱). نمونهٔ واقعی `init.php` موتور errorhandler فعلاً از `RuntimeException` با همین قالب پیام استفاده می‌کند؛ هدف نهایی، انتقال به `MissingDependencyException` است.

## ۶. نمونهٔ واقعی — `init.php` موتور errorhandler

موتور کانونی `errorhandler` (در `src/Engines/errorhandler/init.php`) قرارداد پنج‌مرحله‌ای را به این شکل پیاده می‌کند. مرحلهٔ ۱:

```php
if (\defined('TAVAAN_KERNEL_ACTIVE') && \TAVAAN_KERNEL_ACTIVE === true) {
    return null;
}
```

مرحلهٔ ۲ یک `spl_autoload_register` با پیشوند `Tavaan\Engines\ErrorHandler\` ثبت می‌کند که در زیرپوشه‌های `src`، `contracts` و `exceptions` دنبال فایل می‌گردد. مرحلهٔ ۳ قرارداد `Tavaan\Core\Contracts\Kernel\ErrorhandlerContract` را از سه مسیر کاندید بالا حل می‌کند. مرحلهٔ ۴ `engine.json` را می‌خواند و وابستگی‌های اعلامی را (در صورت حضور `Tavaan\Standalone\Registry`) بررسی می‌کند. مرحلهٔ ۵ نمونه را می‌سازد:

```php
$options = require __DIR__ . '/config/defaults.php';
return new ErrorHandler(ErrorHandlerOptions::fromArray($options));
```

## ۷. تست نقطهٔ ورود مستقل

هر واحد باید `tests/InitTest.php` داشته باشد که رفتار `init.php` را در دو زمینه بررسی کند (بخش ۱۱): (۱) درون فریمورک (`TAVAAN_KERNEL_ACTIVE` تعریف‌شده) `require init.php` باید `null` برگرداند؛ (۲) ساختار `init.php` باید شامل رشتهٔ `TAVAAN_KERNEL_ACTIVE` و `return null` باشد. نمونهٔ کانونی `src/Engines/errorhandler/tests/InitTest.php` دقیقاً این دو را با `TestRunner` می‌سنجد. دروازهٔ ساختاری `bin/gate.php` نیز وجود رشتهٔ `TAVAAN_KERNEL_ACTIVE` در هر `init.php` را بررسی می‌کند.

## ۸. محدودیت‌ها

استفادهٔ مستقل به خواندن مانیفست و حل قرارداد از مسیرهای کاندید وابسته است؛ اگر جزء در محلی خارج از چیدمان Tavaan قرار گیرد و قرارداد پایه همراه آن نباشد، مرحلهٔ ۳ شکست می‌خورد. همچنین بررسی وابستگی‌ها در مرحلهٔ ۴ تنها زمانی مؤثر است که `Tavaan\Standalone\Registry` در دسترس باشد؛ در غیر این صورت، عبور می‌کند (موتورهای بی‌وابستگی مثل errorhandler همیشه از این مرحله عبور می‌کنند).
