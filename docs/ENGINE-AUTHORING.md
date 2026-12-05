# تألیف موتور جدید — Engine Authoring

**مرجع:** سند «ساختار جدید.md»، بخش‌های ۷، ۱۰.۲ و ۱۸ (گام ۱۲) · **نسخهٔ سند:** ۱.۰ · **تاریخ:** ۱۴۰۴/۰۹/۱۴ (۲۰۲۶-۱۲-۰۵)

این سند چگونگی تألیف یک موتور جدید Tavaan را به‌صورت گام‌به‌گام شرح می‌دهد: ساخت اسکلت با CLI، fleshing-out پیاده‌سازی قرارداد، افزودن قرارداد/استثنا/enum اختصاصی، نوشتن تست نقطهٔ ورود، و اجرای دروازهٔ ساختاری. موتور کانونی `errorhandler` در `src/Engines/errorhandler/` مرجع طلایی است و الگوی نهایی هر موتور است.

## ۱. ساخت اسکلت با CLI

ابتدا اسکلت چندفایلی را با سازندهٔ بومی بسازید (گام ۱۲ نقشهٔ راه):

```bash
php bin/tavaan.php make:engine <name>
```

نام باید با الگوی `^[a-z][a-z0-9-]*$` مطابقت داشته باشد (مثل `blog` یا `persian-date`). سازندهٔ `Tavaan\Core\Support\Scaffolder` (در `src/Core/Support/Scaffolder.php`) در `src/Engines/<name>/` این ۱۱ فایل را می‌سازد:

```
engine.json                          # kind: engine، id: engine.<name>، contract_version ^1.0
init.php                             # قرارداد پنج‌مرحله‌ای (Framework Context Guard + autoloader + ...)
contracts/<Name>Contract.php         # قرارداد اختصاصی (interface خالی، برای fleshing-out)
src/<Name>.php                       # پیاده‌ساز EngineContract (register/boot/shutdown/state/manifest)
src/<Name>Factory.php                # کارخانه با create() ایستا
src/Enums/<Name>Type.php             # enum بومی
exceptions/<Name>Exception.php       # ریشهٔ استثناهای موتور (کد ۹۰۰۱)
config/defaults.php                  # return []
tests/<Name>Test.php                 # تست واحد بوت
tests/InitTest.php                   # تست بی‌اثری init.php درون فریمورک
docs/README.md                       # خلاصهٔ واحد
```

فضای‌نام تولیدشده `Tavaan\Engines\<PascalName>` است (مثلاً `blog` → `Tavaan\Engines\Blog`) و شناسهٔ مانیفست `engine.<name>`. قرارداد پایه در `engine.json` روی `Tavaan\Core\Contracts\EngineContract` تنظیم شده. خروجی CLI فهرست فایل‌های ساخته‌شده را چاپ می‌کند.

## ۲. fleshing-out پیاده‌سازی اصلی

فایل `src/<Name>.php` که سازنده تولید کرده، `EngineContract` را پیاده می‌کند. این قرارداد `Type0101LifecycleContract` را extends می‌کند و متدهای `register()`، `boot()`، `shutdown()`، `state()`، `isHealthy()` و `manifest()` را الزامی می‌کند. پیاده‌سازی پیش‌فرض سازنده چرخهٔ عمر را با ثابت‌های `LifecycleContract::STATE_NEW/STATE_REGISTERED/STATE_BOOTED/STATE_SHUTDOWN` دنبال می‌کند و `manifest()` یک `Manifest` DTO با `id`، `version`، `name` برمی‌گرداند.

در این مرحله منطق واقعی موتور را بنویسید: نصب/حذف handler در `boot`/`shutdown`، به‌روزرسانی `state`، و پیاده‌سازی رفتار اختصاصی. مرجع طلایی `src/Engines/errorhandler/src/ErrorHandler.php` است که در `boot()` یک `set_error_handler` نصب می‌کند، در `shutdown()` آن را `restore` می‌کند، و در متد خصوصی `errorHandler(...): never` خطای خام PHP را به `TavaanException` ترجمه و پرتاب می‌کند (قاعدهٔ «هیچ silent failure مجاز نیست»).

## ۳. افزودن قرارداد، گزینه‌ها و enum اختصاصی

قرارداد اختصاصی موتور را در `contracts/` تکمیل کنید (نه در `src/Core/Contracts/`). موتور errorhandler قرارداد `ErrorHandlerOptionsContract` را با متد `convertErrors(): bool` دارد و آن را در `engine.json` با `custom_contracts` نسخه‌بندی می‌کند:

```json
"custom_contracts": { "ErrorHandlerOptionsContract": "1.0.0" }
```

برای موتورهای دارای گزینهٔ پیکربندی، یک `src/<Name>Options.php` به‌صورت `final readonly class` با `fromArray()` بسازید (الگوی `ErrorHandlerOptions`). رفتار نوع‌دار را در `src/Enums/` با `enum` بومی و `match` پیاده کنید (الگوی `ErrorSeverity` که با `match (true)` شدت عددی PHP را به case ترجمه می‌کند). استثناهای اختصاصی را در `exceptions/` در فایل‌های جداگانه با `CODE` و `MESSAGE_ID` یکتا اضافه کنید (الگوی `ErrorHandlerException` و `ErrorHandlerNotFound`).

## ۴. نوشتن تست‌ها

دو دسته تست الزامی است. اول، `tests/<Name>Test.php` برای رفتار اصلی و قرارداد: ساخت با Factory، اجرای چرخهٔ عمر `register → boot → shutdown`، تأیید `isHealthy()` و `state()`، و اعتبارسنجی `manifest()->id`. دوم، `tests/InitTest.php` که بی‌اثری `init.php` درون فریمورک را بررسی می‌کند: `TAVAAN_KERNEL_ACTIVE` تعریف‌شده است و `require init.php` باید `null` برگرداند. موتور کانونی errorhandler همچنین `tests/VersionCompatTest.php` دارد که انطباق با `contracts.lock.json` را تأیید می‌کند.

تست‌ها با `TestRunner` بومی و الگوی `return static function (TestRunner $t): void { ... };` نوشته می‌شوند. برای اجرا: `php bin/test.php` که تست‌های اختصاصی هر واحد را در `src/Engines/**/tests/` کشف و اجرا می‌کند.

## ۵. اجرای دروازهٔ ساختاری

پس از fleshing-out، دروازه را بگذرانید تا انطباق تأیید شود:

```bash
php bin/gate.php
```

دروازه روی هر موتور در `src/Engines/*/engine.json` این بررسی‌ها را اجرا می‌کند: وجود `engine.json` و `kind: engine`؛ وجود `init.php` با رشتهٔ `TAVAAN_KERNEL_ACTIVE`؛ وجود `config/defaults.php` و `docs/README.md` و پوشه‌های `contracts/`، `src/`، `tests/`؛ حداقل ۳ فایل `.php` در `src/`؛ هر فایل `src/*.php` ≤۲۰۰ خط منطقی و ≤۱ موجودیت (تشخیص با `token_get_all`). خروج `۰` یعنی انطباق؛ خروج `۱` یعنی نقص که باید برطرف شود.

## ۶. الگوی کانونی — مرجع طلایی

موتور `errorhandler` کامل‌ترین نمونه است و فراتر از حداقلِ سازنده می‌رود: ۶ فایل در `src/` (`ErrorHandler`، `ErrorHandlerOptions`، `ErrorHandlerFactory`، `Enums/ErrorSeverity`)، ۲ استثنا در `exceptions/`، ۱ قرارداد در `contracts/`، ۲ تست در `tests/`، و `docs/README.md`. هر فایل زیر ۲۰۰ خط منطقی و تنها یک موجودیت دارد؛ از `final readonly class`، `enum`، `match`، و named arguments بهره برده است. هنگام تألیف موتور جدید، ابتدا اسکلت را با `make:engine` بسازید، سپس آن را تا سطح errorhandler flesh out کنید.

## ۷. چک‌لیست نهایی

۱. `php bin/tavaan.php make:engine <name>` اجرا شد. ۲. `src/<Name>.php` قرارداد `EngineContract` را با چرخهٔ عمر کامل پیاده کرد. ۳. قرارداد اختصاصی در `contracts/` و `custom_contracts` در مانیفست. ۴. حداقل ۳ فایل در `src/` (پیاده‌سازی + Factory + Enum حداقل). ۵. استثناهای اختصاصی در `exceptions/` با کد یکتا. ۶. `tests/<Name>Test.php` و `tests/InitTest.php`. ۷. `php bin/gate.php` خروج `۰`. پس از این مراحل، موتور آمادهٔ ادغام در پشته و استفادهٔ مستقل است.
