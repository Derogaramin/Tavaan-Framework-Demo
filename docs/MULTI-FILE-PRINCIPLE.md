# اصل چندفایلی و تفکیک مسئولیت — Multi-File Principle

**مرجع:** سند «ساختار جدید.md»، بخش ۷ (و بخش ۱۶ — دروازهٔ ساختاری) · **نسخهٔ سند:** ۱.۰ · **تاریخ:** ۱۴۰۴/۰۹/۱۴ (۲۰۲۶-۱۲-۰۵)

این سند قواعد چندفایلی Tavaan را شرح می‌دهد: هر واحد از چند فایل با مسئولیت مشخص تشکیل می‌شود، هر فایل تنها یک موجودیت دارد، طول فایل محدود است، و پیاده‌سازی از قابلیت‌های PHP 8.4 بهره می‌برد. دروازهٔ ساختاری `bin/gate.php` این قواعد را روی هر واحد مهاجرت‌شده به‌صورت خودکار اعتبارسنجی می‌کند.

## ۱. الزامات ساختاری

بر اساس بخش ۷.۱ مشخصات، هر واحد چندفایلی این الزامات را رعایت می‌کند:

| الزام | توضیح |
|---|---|
| **تفکیک نوع فایل** | هر `interface`، `class`، `trait`، `enum`، `exception`، `attribute` و DTO در فایل جداگانه |
| **نام فایل = نام موجودیت** | `ErrorHandler.php` فقط کلاس `ErrorHandler`؛ `ErrorHandlerOptionsContract.php` فقط interface؛ `ErrorSeverity.php` فقط enum |
| **حداکثر ۲۰۰ خط منطقی** | فراتر از آن باید به فایل‌های کوچک‌تر یا trait شکسته شود |
| **حداقل فایل هر نوع** | موتور/سرویس/تم ≥ ۳؛ ماژول ≥ ۵؛ پلاگین/کیت ≥ ۲ (در `src/`) |
| **یک موجودیت در هر فایل** | تشخیص با `token_get_all` روی `T_CLASS`/`T_INTERFACE`/`T_TRAIT`/`T_ENUM` |
| **PHP 8.4** | `readonly`، `enum`، `match`، `named args`، `property hooks`، `asymmetric visibility`، `#[\Override]`، `#[\Deprecated]` |

## ۲. الگوی فایل‌های استاندارد

هر واحد از این الگو پیروی می‌کند (بخش ۷.۲): مانیفست هم‌نام، `init.php`، سپس `contracts/` (قراردادهای اختصاصی مثل `<Unit>Contract.php` و `<Unit>OptionsContract.php`)، `src/` (پیاده‌سازی اصلی `<Unit>.php`، `<Unit>Options.php`، `<Unit>Factory.php`، و زیرپوشه‌های `Enums/`، `ValueObjects/`، `Traits/`، `Attributes/`)، `exceptions/` (`<Unit>Exception.php` و `<Unit>NotFound.php`)، `config/defaults.php`، `tests/` (`<Unit>Test.php`، `<Unit>ContractTest.php`، `InitTest.php`)، و `docs/README.md`.

## ۳. حداقل تعداد فایل بر اساس نوع جزء

حداقل‌ها در `bin/gate.php` (تابع `minSrcFiles`) به این شکل اعمال می‌شوند:

| نوع جزء | حداقل فایل در `src/` |
|---|---|
| Module | ≥ ۵ |
| Engine · Service · Theme | ≥ ۳ |
| Plugin · Kit | ≥ ۲ |

این تعداد شمارش بازگشتی همهٔ فایل‌های `.php` درون `src/` (شامل زیرپوشه‌های `Enums/`، `ValueObjects/` و ...) است. اگر شمارش زیر حد باشد، دروازه خطای «حداقل N فایل src لازم است» گزارش می‌کند.

## ۴. اصل طول فایل (≤ ۲۰۰ خط منطقی)

دروازه با تابع `logicalLines` خطوط منطقی را می‌شمارد: خط خالی، خطی که با `//`، `*` یا `/*` شروع می‌شود نادیده گرفته می‌شود و بقیه شمرده می‌شود. هر فایل `.php` در `src/` که بیش از ۲۰۰ خط منطقی داشته باشد، دروازه را قرمز می‌کند. راهکار تجزیه: استخراج رفتار تکراری به `Traits/`، شکستن DTO بزرگ به چند ValueObject کوچک‌تر، و انتقال منطق کمکی به کلاس کمکی جداگانه. این قانون خوانایی، بازبینی و نگه‌داری را تضمین می‌کند.

## ۵. اصل یک موجودیت در هر فایل

دروازه با `token_get_all` فایل را اسکن می‌کند و شمار `T_CLASS`/`T_INTERFACE`/`T_TRAIT` (که با `T_WHITESPACE` دنبال شوند) و `T_ENUM` را می‌شمارد. اگر شمارش بیش از یک باشد، خطای «بیش از یک موجودیت» گزارش می‌شود. این قانون از درهم‌آمیختن مسئولیت‌ها در یک فایل جلوگیری می‌کند و بارگذار خودکار را قابل‌پیش‌بینی می‌کند: نام فایل دقیقاً نام موجودیت است و مسیر فایل از FQCN قابل استنتاج است.

## ۶. بهره‌گیری از PHP 8.4 — نمونهٔ کانونی errorhandler

موتور کانونی `errorhandler` (در `src/Engines/errorhandler/`) نمونهٔ کامل این اصل است:

- **`src/ErrorHandler.php`** — `final class ErrorHandler implements ErrorhandlerContract` با ویژگی `private string $state` و سازنده با پارامتر پیش‌فرض `new ErrorHandlerOptions()` (named-arg-friendly). متدهای چرخهٔ عمر `register/boot/shutdown/state/isHealthy/manifest` و یک متد خصوصی `errorHandler(...): never` که با `match` درون `ErrorSeverity::fromInt()` شدت را ترجمه می‌کند.
- **`src/ErrorHandlerOptions.php`** — `final readonly class` با ویژگی‌های `public bool $convertErrors` و `public ?string $logPath`، متد ایستا `fromArray()` با named arguments، پیاده‌ساز `ErrorHandlerOptionsContract`.
- **`src/Enums/ErrorSeverity.php`** — `enum ErrorSeverity: string` با `match (true)` در `fromInt()` و `match ($this)` در `label()`. برچسب دوزبانه تولید می‌کند.
- **`src/ErrorHandlerFactory.php`** — `final class` با یک متد ایستا `create()` — تنها مسئول ساخت نمونه.
- **`exceptions/ErrorHandlerException.php`** و **`ErrorHandlerNotFound.php`** — هر یک در فایل جداگانه، با `CODE` و `MESSAGE_ID` یکتا.
- **`contracts/ErrorHandlerOptionsContract.php`** — تنها یک interface با یک متد.

این چیدمان ۶ موجودیت در ۶ فایل جداگانه است؛ هیچ فایلی بیش از یک موجودیت ندارد و همه زیر ۲۰۰ خط منطقی‌اند.

## ۷. اعمال در دروازهٔ ساختاری

`bin/gate.php` روی هر واحد مهاجرت‌شده (پوشه‌هایی با `<kind>.json`) این بررسی‌ها را اجرا می‌کند: وجود مانیفست هم‌نام و تطبیق `kind`؛ وجود `init.php` با رشتهٔ `TAVAAN_KERNEL_ACTIVE` (Framework Context Guard)؛ وجود `config/defaults.php` و `docs/README.md` و پوشه‌های `contracts/`، `src/`، `tests/`؛ شمارش حداقل فایل `src`؛ و برای هر فایل `src/*.php` بررسی ≤۲۰۰ خط منطقی و ≤۱ موجودیت. خروج دروازه `۰` یعنی همهٔ واحدهای مهاجرت‌شده انطباق دارند؛ خروج `۱` یعنی نقص. واحدهای مهاجرت‌نشده (مانیفست‌های قدیمی در `manifests/`) به‌عنوان `PENDING` گزارش می‌شوند، نه نقص.

## ۸. دستور کار مؤلف

هنگام تألیف یا بازبینی یک واحد، این چک‌لیست را بگذرانید: هر موجودیت در فایل خودش؛ نام فایل = نام موجودیت؛ هیچ فایل بیش از ۲۰۰ خط منطقی؛ حداقل فایل `src` رعایت شده؛ حداقل یک `enum` یا `readonly class` در واحدهای پیچیده؛ قرارداد اختصاصی در `contracts/` واحد نه در Core؛ تست اختصاصی در `tests/` واحد. سپس `php bin/gate.php` را اجرا کنید تا انطباق تأیید شود.
