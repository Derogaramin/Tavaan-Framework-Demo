# معماری Tavaan — نمای کلی ساختار چندفایلی

**مرجع:** سند «ساختار جدید.md»، بخش‌های ۲ تا ۸ · **نسخهٔ سند:** ۱.۰ · **تاریخ:** ۱۴۰۴/۰۹/۱۴ (۲۰۲۶-۱۲-۰۵)

این سند نمای کلی معماری جدید Tavaan Framework را پس از مهاجرت به ساختار **چندفایلی و مستقل‌از‌واحد** شرح می‌دهد. هدف، تبیین تفکیک فریمورک از اپلیکیشن، شش جزء اجرایی، جهت وابستگی یک‌طرفه، تضمین بی‌اثری `init.php` و قواعد بارگذار خودکار است. جزئیات قراردادها، چندفایلی، استفادهٔ مستقل و تألیف موتورها در سندهای هم‌دسته (`CONTRACT-VERSIONING.md`، `MULTI-FILE-PRINCIPLE.md`، `STANDALONE-USAGE.md`، `ENGINE-AUTHORING.md`) آمده است.

## ۱. تفکیک ریشهٔ پروژه

ریشهٔ پروژه به دو ناحیهٔ صریح تقسیم می‌شود (بخش ۳ و ۸ مشخصات):

- **`src/`** — فریمورک خالص و قابل‌توزیع‌یکننده: فقط `src/Core/` (هسته) و `src/Engines/<name>/` (موتورهای چندفایلی).
- **`app/`** — اپلیکیشن: پنج جزء اپلیکیشنی (`Plugins/`، `Modules/`، `Services/`، `Themes/`، `Kits/`) به‌همراه لایه‌های سنتی اپ (Controllers، Models، Views، Services، Providers) که درون همان ماژول/سرویس/تم ادغام شده‌اند.

پوشه‌های کمکی ریشه عبارت‌اند از: `public/` (ریشهٔ وب و `index.php`)، `config/` (override اپلیکیشن شامل `profile.json` و فایل‌های هر جزء)، `storage/` (runtime: cache/logs/sessions/uploads)، `tests/` (فقط Integration و Acceptance، نه تست اختصاصی واحد)، `docs/` (مستندات و ADR)، `bin/` (`tavaan.php`، `gate.php`، `test.php`، `server.php`)، و فایل‌های متادیتا: `bootstrap.php`، `app.json`، `contracts.lock.json`، `version.json`، `composer.json`.

> **تفکیک `bootstrap.php` و `init.php`:** `bootstrap.php` در ریشه مسئول راه‌اندازی `Kernel` است؛ `init.php` در ریشهٔ هر واحد مسئول راه‌اندازی مستقل همان واحد است. این دو هرگز یکدیگر را فراخوانی نمی‌کنند (بخش ۳).

## ۲. شش جزء اجرایی

هر جزء مانیفست هم‌نام با نوع خود، نقطهٔ ورود مستقل `init.php`، قرارداد اختصاصی در `contracts/`، و تست اختصاصی در `tests/` دارد (بخش ۴ و ۵):

| # | جزء | محل | مانیفست | حداقل فایل `src/` |
|---|---|---|---|---|
| ۱ | Engine | `src/Engines/` | `engine.json` | ≥ ۳ |
| ۲ | Module | `app/Modules/` | `module.json` | ≥ ۵ |
| ۳ | Plugin | `app/Plugins/` | `plugin.json` | ≥ ۲ |
| ۴ | Service | `app/Services/` | `service.json` | ≥ ۳ |
| ۵ | Theme | `app/Themes/` | `theme.json` | ≥ ۳ |
| ۶ | Kit | `app/Kits/` | `kit.json` | ≥ ۲ |

قوانین نام‌گذاری مانیفست (بخش ۵): نام فایل هم‌نام با نوع جزء است و مقدار `kind` با آن مطابقت دارد (`"engine"`، `"plugin"`، …). هیچ `manifest.json` عمومی وجود ندارد؛ `ManifestReader` در هر پوشهٔ واحد فقط مانیفست هم‌نام را جستجو می‌کند. مانیفست ریشهٔ پروژه `app.json` است با `"kind": "app"`.

## ۳. جهت وابستگی یک‌طرفه

وابستگی‌ها فقط در یک جهت مجازند (بخش ۱۳ مشخصات):

```
Kits ──► Themes ──► Services ──► Modules ──► Plugins ──► Engines ──► Core
```

خلاصهٔ قواعد مرز: `src/Engines/` هرگز به `app/` وابسته نیست؛ `app/Plugins/` فقط به `src/Engines/` و `src/Core/`؛ `app/Modules/` به Plugins/Engines/Core؛ `app/Services/` به Modules/Plugins/Engines/Core؛ `app/Themes/` به Engines/Core؛ `app/Kits/` تنها ترکیب‌کننده است و بقیه را در بر می‌گیرد. هیچ `import` مستقیمی بین `src/` دو واحد هم‌رده مجاز نیست و قراردادهای پایه فقط در `src/Core/Contracts/` قرار دارند.

## ۴. بارگذار خودکار بومی

`bootstrap.php` دو بارگذار ثبت می‌کند (بدون Composer، بدون وابستگی خارجی):

۱. **PSR-4 پایه:** `Tavaan\ → src/` — واحدهای تک‌فایلی قدیمی را حل می‌کند.
۲. **بارگذار واحدهای چندفایلی:** نگاشت `Tavaan\{Engines,Plugins,Modules,Services,Themes,Kits}\<Unit>\<rest>` به `<baseDir>/<dir>/{src,contracts,exceptions}/<rest>.php`. نام دایرکتوری به دو شکل کاندید امتحان می‌شود: `strtolower($unit)` (مثل `errorhandler`) و `strtolower(preg_replace('/([a-z0-9])([A-Z])/', '$1-$2', $unit))` (مثل `attribute-scanner`). زیرپوشه‌های جستجو به‌ترتیب `src`، `contracts`، `exceptions` هستند.

## ۵. تضمین بی‌اثری `init.php` درون فریمورک

هر واحد یک `init.php` در ریشهٔ خود دارد که **نقطهٔ ورود مستقل** آن است (بخش ۱۰.۹). درون فریمورک، `Kernel` هرگز `init.php` هیچ جزئی را `require` نمی‌کند — بارگذاری فقط از طریق بارگذار خودکار و فایل‌های `src/` انجام می‌شود (تضمین ساختاری). `bootstrap.php` در ابتدای اجرا ثابت `TAVAAN_KERNEL_ACTIVE = true` را تعریف می‌کند؛ هر `init.php` در مرحلهٔ ۱ این ثابت را بررسی و در صورت `true` بودن `return null` می‌کند (تضمین دفاعی). تست `tests/Integration/StandaloneInitTest.php` بازگشت `null` و نبود عارضه را در همهٔ `init.php`ها تأیید می‌کند (تضمین تستی). جزئیات پنج مرحلهٔ `init.php` در `STANDALONE-USAGE.md` آمده است.

## ۶. آناتومی استاندارد هر واحد

هر واحد چندفایلی از این ساختار پیروی می‌کند (بخش ۹): `<kind>.json`، `init.php`، `contracts/` (قراردادهای اختصاصی)، `src/` (پیاده‌سازی چندفایلی شامل `Enums/`، `ValueObjects/`، `Traits/`، `Attributes/`)، `exceptions/`، `config/defaults.php`، `tests/` (شامل `InitTest.php`)، `docs/README.md`. قراردادهای اختصاصی هرگز در `src/Core/Contracts/` تکرار نمی‌شوند و تست اختصاصی هرگز در `tests/` ریشه قرار نمی‌گیرد.

## ۷. نقشهٔ نگاشت لایه‌های سنتی

لایه‌های سنتی MVC درون جزء اپلیکیشنی مربوطه ادغام می‌شوند (بخش ۱۴): Controllers در `app/Modules/<m>/src/Presentation/Controllers/`، Models در `app/Modules/<m>/src/Domain/`، Views در `src/Presentation/Views/` یا `app/Themes/<t>/resources/templates/`، Services در `app/Services/<s>/src/` یا `src/Application/`، Providers در `providers/` همان جزء. این ادغام باعث ریشهٔ خلوت و استقلال هر جزء می‌شود.

## ۸. وضعیت مهاجرت

بر اساس `docs/MIGRATION-ROADMAP.md`، بنیان (گام ۰: `src/Core/`، `contracts.lock.json`، `ContractResolver`، استثناها با BC shim) و الگوی کانونی برای هر شش جزء (errorhandler، router-attribute-scanner، blog، payment-gateway، official، cms-kit) تکمیل شده‌اند. دروازهٔ ساختاری `bin/gate.php` (گام ۱۱) و CLI سازنده `tavaan make:` (گام ۱۲) فعال‌اند. مهاجرت انبوه ۱۲۴ موتور باقی‌مانده با `tavaan make:engine` و اسکریپت مهاجرت مکانیکی ادامه دارد؛ وضعیت هر گام در نقشهٔ راه ردیابی می‌شود.
